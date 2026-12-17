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
 *   id = "file_to_release"
 * )
 */
class FileToRelease extends ProcessPluginBase implements ContainerFactoryPluginInterface {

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
    if (is_null($value)) {
      return NULL;
    }

    $database = $this->switchToMigrationDatabase();
    $file = $this->getFile($database, $value);
    Database::setActiveConnection();

    if ($file) {
      return $this->processFile($database, $value, $file);
    }

    return NULL;
  }

  /**
   * Switch to the migration database and return the database connection.
   */
  private function switchToMigrationDatabase() {
    Database::setActiveConnection('migrate');
    return Database::getConnection();
  }

  /**
   * Get a file from the database using its ID.
   */
  private function getFile($database, $value) {
    return $database->query('SELECT * FROM {file_managed} WHERE fid = :fid', [':fid' => $value])->fetchObject();
  }

  /**
   * Processes a file if it is found in the database.
   */
  private function processFile($database, $value, $file) {
    $description = $this->getFileDescription($database, $value);
    if (stripos($description, 'release') === FALSE) {
      return NULL;
    }

    $uri = str_replace('public://', '', $file->uri);
    $data = $this->fetchData($uri);
    if (is_null($data)) {
      return NULL;
    }

    $notifService = \Drupal::service('file_system');
    $destination_realpath = $notifService->realpath($file->uri);
    if (empty($destination_realpath)) {
      \Drupal::logger('custom_migration')->warning('Keeping the file inside the default/files,
           due to empty destination path for file: ' . $uri);
      $destination_realpath = 'public://' . $uri;
    }

    $media_id = $this->saveFileAndCreateMedia($data, $file, $description, $destination_realpath);
    return $media_id;
  }

  /**
   * Get the description of a file from the database using its ID.
   */
  private function getFileDescription($database, $value) {
    return $database
      ->query('SELECT field_resource_files_description FROM {field_revision_field_resource_files} WHERE field_resource_files_fid = :fid', [':fid' => $value])
      ->fetchField();
  }

  /**
   * Fetch data from an URL connected to a provided URI.
   */
  private function fetchData($uri) {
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

    return $data;
  }

  /**
   * Save fetched data as a new file.
   */
  private function saveFileAndCreateMedia($data, $file, $description, $destination_realpath) {
    file_put_contents($destination_realpath, $data);
    $file_entity = File::create([
      'uri' => $file->uri,
      'uid' => '1',
      'status' => '1',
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
