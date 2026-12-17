<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * This plugin handles the string from the field_appeared_in field.
 *
 * @MigrateProcessPlugin(
 *   id = "appeared_handle"
 * )
 */
class AppearedHandle extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (strpos($value, ',') !== FALSE) {
      [$message, $date] = explode(',', $value, 2);
      $date = trim($date);
      if (preg_match('/\d+|jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?/i', $date)) {
        return trim($message);
      }
    }
    return $value;
  }

}
