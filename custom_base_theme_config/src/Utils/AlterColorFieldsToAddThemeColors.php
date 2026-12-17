<?php

namespace Drupal\custom_base_theme_config\Utils;

use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\Display\EntityFormDisplayInterface;

/**
 * Utility class to replace color options in color field widgets.
 *
 * This helper extracts color palette values from theme settings configuration
 * and applies them to color field widgets.
 */
class AlterColorFieldsToAddThemeColors {

  /**
   * Gets color values from theme settings configuration.
   *
   * @param \Drupal\Core\Config\ImmutableConfig $config
   *   The custom_base_theme_config.settings configuration object.
   * @param string $palette_key
   *   The palette key to extract colors from (e.g., 'primary_color',
   *   'default'). Defaults to 'primary_color'.
   *
   * @return array
   *   Array of hex color strings, or empty array if palette not found.
   */
  public static function getColorsFromConfig(
    ImmutableConfig $config,
    string $palette_key = 'primary_color',
  ): array {
    $palette = $config->get("color_palette.$palette_key") ?? $config->get("color_palette.default");

    if (empty($palette)) {
      return array_values($config->get("color_palette.default"));
    }

    // Extract hex values from palette (palette is key => hex_value).
    return array_values($palette);
  }

  /**
   * Replaces color options for specified fields in a form display.
   *
   * @param \Drupal\Core\Entity\Display\EntityFormDisplayInterface $form_display
   *   The form display to alter.
   * @param array $field_names
   *   Array of field machine names to alter.
   * @param array $colors
   *   Array of hex color strings (e.g., ['#ffffff', '#000000']).
   */
  public static function replaceColorsForFields(
    EntityFormDisplayInterface $form_display,
    array $field_names,
    array $colors,
  ): void {
    if (empty($field_names) || empty($colors)) {
      return;
    }

    $colors_string = implode(',', $colors);

    foreach ($field_names as $field_name) {
      $component = $form_display->getComponent($field_name);

      if (!$component) {
        continue;
      }

      // Only alter color field widgets.
      if (!self::isColorFieldWidget($component['type'])) {
        continue;
      }

      // Replace the default colors.
      $component['settings']['default_colors'] = $colors_string;
      $form_display->setComponent($field_name, $component);
    }
  }

  /**
   * Gets field names to alter based on form display context.
   *
   * @param array $context
   *   An associative array containing:
   *   - entity_type: The entity type, e.g., 'node', 'paragraph'.
   *   - bundle: The bundle, e.g., 'article', 'legacy_banner'.
   *   - form_mode: The form mode, e.g. 'default', 'inline'.
   *
   * @return array
   *   Array of field machine names to alter, or empty array.
   */
  public static function getFieldsForContext(array $context): array {
    $allowed_entity_types = ['paragraph'];

    if (!in_array($context['entity_type'], $allowed_entity_types)) {
      return [];
    }

    return [
      'field_background_color',
      'field_text_color',
    ];
  }

  /**
   * Applies colors from config to form display based on context.
   *
   * This is the main entry point that combines all logic:
   * - Determines which fields to alter based on context
   * - Gets colors from configuration
   * - Applies colors to the fields.
   *
   * @param \Drupal\Core\Config\ImmutableConfig $config
   *   The custom_base_theme_config.settings configuration object.
   * @param \Drupal\Core\Entity\Display\EntityFormDisplayInterface $form_display
   *   The form display to alter.
   * @param array $context
   *   An associative array containing:
   *   - entity_type: The entity type, e.g., 'node', 'paragraph'.
   *   - bundle: The bundle, e.g., 'article', 'legacy_banner'.
   *   - form_mode: The form mode, e.g. 'default', 'inline'.
   * @param string $palette_key
   *   The palette key to extract colors from. Defaults to 'primary_color'.
   */
  public static function applyColorsToFormDisplay(
    ImmutableConfig $config,
    EntityFormDisplayInterface $form_display,
    array $context,
    string $palette_key = 'primary_color',
  ): void {
    // Get fields to alter based on context.
    $field_names = self::getFieldsForContext($context);

    if (empty($field_names)) {
      return;
    }

    // Get colors from config.
    $colors = self::getColorsFromConfig($config, $palette_key);

    if (empty($colors)) {
      return;
    }

    // Apply colors to fields.
    self::replaceColorsForFields($form_display, $field_names, $colors);
  }

  /**
   * Checks if a widget type is a color field widget.
   *
   * @param string $widget_type
   *   The widget type to check.
   *
   * @return bool
   *   TRUE if it's a color field widget, FALSE otherwise.
   */
  protected static function isColorFieldWidget(string $widget_type): bool {
    return in_array($widget_type, [
      'color_field_widget_box',
      'color_field_widget_grid',
      'color_field_widget_html5',
    ]);
  }

}
