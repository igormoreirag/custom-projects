<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Provides a 'AuthorMigrationLookup' migrate process plugin.
 *
 * @MigrateProcessPlugin(
 *   id = "author_migration_lookup"
 * )
 */
class AuthorMigrationLookup extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (empty($value['target_id'])) {
      return NULL;
    }

    $database = \Drupal::database();
    $query = $database->select('migrate_map_upgrade_d7_node_complete_authors', 'm')
      ->fields('m', ['destid1'])
      ->condition('sourceid1', $value['target_id']);

    $result = $query->execute()->fetchField();
    return $result;
  }

}
