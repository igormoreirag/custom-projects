<?php

namespace Drupal\custom_migration\Plugin\migrate\source;

use Drupal\migrate\Row;
use Drupal\migrate_drupal\Plugin\migrate\source\d7\FieldableEntity;

/**
 * Provides Drupal 7 taxonomy term locales source plugin.
 *
 * @MigrateSource(
 *   id = "d7_taxonomy_term_entity_translation_set",
 *   source_module = "i18n"
 * )
 */
class TermTranslationSet extends FieldableEntity {

  /**
   * {@inheritdoc}
   */
  public function query() {
    $query = $this->select('taxonomy_term_data', 'ttd')->fields('ttd');
    $query->addExpression(" (SELECT MIN(tid) FROM taxonomy_term_data ttd2 WHERE ttd2.i18n_tsid=ttd.i18n_tsid) ", "ttd2_tid");
    $query->innerJoin('taxonomy_vocabulary', 'tv', 'ttd.vid=tv.vid');
    $query->condition('tv.machine_name', 'categories');
    $query->condition('ttd.i18n_tsid', 0, '<>');
    $query->orderBy('ttd.i18n_tsid', 'ASC');
    $query->orderBy('ttd.tid', 'DESC');
    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row) {
    $vocabulary = $row->getSourceProperty('bundle');
    $language = $row->getSourceProperty('language');
    $tid = $row->getSourceProperty('tid');
    foreach ($this->getFields('taxonomy_term', $vocabulary) as $field_name => $field) {
      $row->setSourceProperty($field_name, $this->getFieldValues('taxonomy_term', $field_name, $tid, NULL, $language));
    }
    return parent::prepareRow($row);
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'tid' => $this->t('TID of Taxonomy Term.'),
      'name' => $this->t('Name of Taxonomy Term.'),
      'description' => $this->t('Description of Taxonomy Term.'),
      'language' => $this->t('The target language for this translation.'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'tid' => [
        'type' => 'integer',
        'alias' => 'ttd',
      ],
      'language' => [
        'type' => 'string',
        'alias' => 'ttd',
      ],
    ];
  }

}
