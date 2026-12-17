<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Handles the src values in the body field.
 *
 * @MigrateProcessPlugin(
 *   id = "img_handler"
 * )
 */
class EmbedImgHandler extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $pattern = '/<img[^>]+src="([^">]+)"/';
    $file_system = \Drupal::service('file_system');
    $image_directory = 'public://uploaded/';

    // Check if the body contains <img> tags.
    if (preg_match_all($pattern, $value, $matches)) {
      foreach ($matches[1] as $src) {
        // Check if the src is a Base64 encoded image.
        if (strpos($src, 'data:image') === 0) {
          [$type, $image_data] = explode(';', $src);
          [, $image_data] = explode(',', $image_data);
          $image_type = str_replace('data:image/', '', $type);
          $decoded_image = base64_decode($image_data);
          $filename = uniqid() . '.' . $image_type;

          $destination_realpath = $file_system->realpath($image_directory) . '/' . $filename;
          file_put_contents($destination_realpath, $decoded_image);
          $file_entity = File::create([
            'uri' => $image_directory . '/' . $filename,
            'uid' => 1,
            'status' => 1,
          ]);
          $file_entity->save();

          $media = Media::create([
            'bundle' => 'image',
            'field_media_image' => [
              'target_id' => $file_entity->id(),
              'alt' => $filename,
              'uri' => $file_entity->getFileUri(),
            ],
          ]);
          $media->save();
          $value = str_replace($src, $media->field_media_image->entity->createFileUrl(), $value);
        }
        else {
          $old_src = $src;
          if (strpos($src, 'http') !== 0) {
            $src = 'https://www.source_domain.com' . $src;
          }

          $file_headers = @get_headers($src);
          if (!$file_headers || $file_headers[0] == 'HTTP/1.1 404 Not Found') {
            error_log("File does not exist: " . $src);
            return NULL;
          }
          else {
            $data = @file_get_contents($src);
            if ($data === FALSE) {
              throw new \Exception('Failed to fetch file, field will return null: ' . $src);
            }
          }

          $filename = basename($src);
          $file_path = $image_directory . $filename;
          file_put_contents($file_path, $data);
          $file_entity = File::create([
            'uri' => $image_directory . '/' . $filename,
            'uid' => 1,
            'status' => 1,
          ]);
          $file_entity->save();

          $media = Media::create([
            'bundle' => 'image',
            'field_media_image' => [
              'target_id' => $file_entity->id(),
              'alt' => $filename,
              'uri' => $file_entity->getFileUri(),
            ],
          ]);
          $media->save();
          $value = str_replace($old_src, $media->field_media_image->entity->createFileUrl(), $value);
        }

        // Replace the old canvasJs path with the new path.
        $oldPath = 'sites/all/themes/custom_theme/js/jquery.canvasjs.min.js';
        if (strpos($value, $oldPath) !== FALSE) {
          $newPath = 'themes/custom/custom_theme/src/js/jquery.canvasjs.min.js';
          $value = str_replace($oldPath, $newPath, $value);
        }
      }
    }

    return $value;
  }

}
