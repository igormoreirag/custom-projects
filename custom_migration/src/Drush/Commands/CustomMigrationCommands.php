<?php

namespace Drupal\custom_migration\Drush\Commands;

use Drupal\Core\Utility\Token;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A Drush commandfile.
 */
final class CustomMigrationCommands extends DrushCommands {

  /**
   * Constructs a CustomMigrationCommands object.
   */
  public function __construct(
    private readonly Token $token,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('token'),
    );
  }

  /**
   * Update commentary nodes.
   */
  #[CLI\Command(name: 'custom_migration:update_commentary_nodes', aliases: ['ucn'])]
  public function updateCommentaryNodes() {
    $entityTypeManager = \Drupal::entityTypeManager();
    $nodeStorage = $entityTypeManager->getStorage('node');

    $total = $nodeStorage->getQuery()
      ->condition('type', 'commentary')
      ->accessCheck(FALSE)
      ->count()
      ->execute();

    $batchSize = 50;
    $iterations = ceil($total / $batchSize);

    $old_values = [
      4045, 4046, 4047, 4048,
      4049, 4050, 4053, 4056,
      4058, 4678, 4679, 17253,
    ];

    $migrated_tid = $this->getMigratedTid($old_values);

    for ($i = 0; $i < $iterations; $i++) {
      $offset = $i * $batchSize;

      $query = $nodeStorage->getQuery();
      $nids = $query->condition('type', 'commentary')
        ->accessCheck(FALSE)
        ->range($offset, $batchSize)
        ->execute();

      $this->logger()->notice('Processing batch ' . ($i + 1) . ' of ' . $iterations);

      if (is_array($nids) && !empty($nids)) {
        $nodes = $nodeStorage->loadMultiple($nids);
        foreach ($nodes as $node) {
          $field_category = $node->get('field_category')->getValue();
          foreach ($field_category as $key => $value) {
            foreach ($migrated_tid as $tid) {
              if ($value['target_id'] == $tid) {
                $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($tid);
                $term_name = $term->getName();
                $query = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->getQuery();
                $query->condition('name', $term_name);
                $query->condition('tid', $tid, '<>')->accessCheck(FALSE);
                $tids = $query->execute();
                if (!empty($tids)) {
                  $new_tid = reset($tids);
                  $field_category[$key]['target_id'] = $new_tid;
                }
              }
            }
          }
          $node->set('field_category', $field_category);
          $node->save();
        }

        foreach ($migrated_tid as $tid) {
          $query = $nodeStorage->getQuery();
          $query->condition('field_category.target_id', $tid)->accessCheck(FALSE);
          $nids = $query->execute();
          if (empty($nids)) {
            $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($tid);
            if ($term) {
              $term->delete();
            }
          }
        }
      }
    }

    $this->logger()->success(dt('Nodes updated and terms deleted.'));
  }

  /**
   * Get migrated tid.
   */
  public function getMigratedTid(array $old_values) {
    $database = \Drupal::database();
    $query = $database->select('migrate_map_upgrade_d7_taxonomy_term_blog_categories', 'm')
      ->fields('m', ['destid1'])
      ->condition('sourceid1', $old_values, 'IN');
    $result = $query->execute()->fetchAllKeyed(0, 0);

    $migrated_tid = [];
    foreach ($result as $tid) {
      $migrated_tid[] = $tid;
    }

    return $migrated_tid;
  }

}
