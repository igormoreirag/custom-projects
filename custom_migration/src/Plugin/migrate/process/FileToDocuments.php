<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\Core\Database\Database;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\file\Entity\File;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates a media entity from a file and returns the media entity ID.
 *
 * @MigrateProcessPlugin(
 *   id = "file_to_documents"
 * )
 */
class FileToDocuments extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a FileToRelease object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if ($value !== NULL) {
      // Switch to the Drupal 7 database.
      Database::setActiveConnection('migrate');
      $database = Database::getConnection();
      $file = $database->query('SELECT * FROM {file_managed} WHERE fid = :fid', [':fid' => $value])->fetchObject();
      Database::setActiveConnection();

      if ($file) {
        // Check if is neither "release", "infographic", image or .xls file.
        $file_extension = pathinfo($file->uri, PATHINFO_EXTENSION);
        $description = $database->query('SELECT field_resource_files_description FROM {field_revision_field_resource_files} WHERE field_resource_files_fid = :fid', [':fid' => $value])->fetchField();
        if ((stripos($description, 'infographic') !== FALSE) ||
          (stripos($description, 'release') !== FALSE) ||
          (in_array($file_extension, ['xls', 'xlsx']))) {
          return NULL;
        }

        $uri = str_replace('public://', '', $file->uri);
        try {
          $data = file_get_contents('https://www.source_domain.com/sites/default/files/' . $uri);
          if ($data === FALSE) {
            throw new \Exception('Failed to fetch file: ' . $uri);
          }
        }
        catch (\Exception $e) {
          \Drupal::logger('custom_migration')->error($e->getMessage());
          return NULL;
        }

        $destination = $file->uri;
        $destination_realpath = \Drupal::service('file_system')->realpath($destination);
        if (empty($destination_realpath)) {
          \Drupal::logger('custom_migration')->warning('Keeping the file inside the default/files,
           due to empty destination path for file: ' . $uri);
          $destination_realpath = 'public://' . $file->filename;
        }

        file_put_contents($destination_realpath, $data);

        $file_entity = File::create([
          'uri' => $destination,
          'uid' => 1,
          'status' => 1,
        ]);
        $file_entity->save();

        $media = $this->entityTypeManager->getStorage('media')->create([
          'bundle' => 'document',
          'field_media_document' => [
            'target_id' => $file_entity->id(),
            'uri' => $file_entity->getFileUri(),
          ],
        ]);

        $media->setName($description);
        $media->save();
        return $media->id();
      }
    }
    return NULL;
  }

}
