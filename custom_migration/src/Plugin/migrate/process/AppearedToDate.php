<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * This plugin handles the date from the field_appeared_in field.
 *
 * @MigrateProcessPlugin(
 *   id = "appeared_to_date"
 * )
 */
class AppearedToDate extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $parts = explode(',', $value);
    $day = '1';
    $month = '';
    $year = '';

    foreach ($parts as $part) {
      $words = explode(' ', trim($part));
      foreach ($words as $word) {
        if (preg_match('/\b\d{4}\b/', $word, $matches)) {
          $year = $matches[0];
        }
        elseif (preg_match('/\b\d{1,2}\b/', $word, $matches)) {
          $day = $matches[0];
        }
        elseif (preg_match('/\b(?:jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\b/i', $word, $matches)) {
          $month = $matches[0];
        }
      }
    }

    if ($month && $year) {
      $date = "$month $day, $year 10:00am";
      if (($timestamp = strtotime($date)) !== FALSE) {
        $date = DrupalDateTime::createFromTimestamp($timestamp);
        return $date->format('Y-m-d\TH:i:s');
      }
    }

    $created = $row->getSourceProperty('created');
    if ($created) {
      $date = DrupalDateTime::createFromTimestamp($created);
      return $date->format('Y-m-d\TH:i:s');
    }

    return NULL;
  }

}
