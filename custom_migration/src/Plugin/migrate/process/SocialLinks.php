<?php

namespace Drupal\custom_migration\Plugin\migrate\process;

use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * This plugin handles the migration of the social links fields.
 *
 * @MigrateProcessPlugin(
 *   id = "social_links"
 * )
 */
class SocialLinks extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $social_links = [];

    // Process the Twitter handle field.
    if ($twitter_handle = $row->getSourceProperty('field_twitter_handle')) {
      $social_links[] = [
        'social' => 'twitter',
        'link' => $twitter_handle[0]['value'],
      ];
    }

    // Process the Facebook profile field.
    if ($facebook_profile = $row->getSourceProperty('field_facebook_profile')) {
      $social_links[] = [
        'social' => 'facebook',
        'link' => $facebook_profile[0]['value'],
      ];
    }

    // Process the LinkedIn profile field.
    if ($linkedin_profile = $row->getSourceProperty('field_linkedin_profile')) {
      $social_links[] = [
        'social' => 'linkedin',
        'link' => $linkedin_profile[0]['value'],
      ];
    }

    return $social_links;
  }

}
