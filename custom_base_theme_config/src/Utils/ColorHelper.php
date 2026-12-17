<?php

namespace Drupal\custom_base_theme_config\Utils;

class ColorHelper {

  /**
   * Converts a hex color code to an RGB string.
   *
   * @param string $hex
   *   The hex color code, with or without the leading '#'.
   *
   * @return string|null
   *   The RGB representation as a string "R, G, B" or NULL if invalid.
   */
  public static function hexToRgb(string $hex): ?string {
    $hex = ltrim($hex, '#');

    if (strlen($hex) === 3) {
      $hex = "$hex[0]$hex[0]$hex[1]$hex[1]$hex[2]$hex[2]";
    }

    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
      return NULL;
    }

    $rgb = [
      hexdec(substr($hex, 0, 2)),
      hexdec(substr($hex, 2, 2)),
      hexdec(substr($hex, 4, 2)),
    ];
    return implode(', ', $rgb);
  }

  /**
   * Builds radio options from a color map.
   *
   * @param array $color_map
   *   An associative array where keys are color names and values are hex codes.
   * @param bool $allow_custom
   *   Whether to include an option for custom colors.
   *
   * @return array
   *   An associative array suitable for use in a radio button form element.
   */
  public static function buildRadioOptionsFromColors(array $color_map, bool $allow_custom = FALSE): array {
    $options = [];
    foreach ($color_map as $key => $hex) {
      $label = ucfirst($key) . " ($hex)";
      $options[$key] = $label;
    }

    if ($allow_custom) {
      $options['custom'] = t('Custom color');
    }

    return $options;
  }

  /**
   * Extracts the hex value from a label.
   *
   * @param string $label
   *   The label containing the hex value.
   *
   * @return string|null
   *   The extracted hex value or NULL if not found.
   */
  public static function extractHexFromLabel(string $label): ?string {
    if (preg_match('/\((#[0-9A-Fa-f]{6})\)$/', $label, $matches)) {
      return $matches[1];
    }
    return NULL;
  }

  public static function extractColorNameFromLabel(string $label): ?string {
    // Match the color name before the first parenthesis.
    if (preg_match('/^([^(]+)/', $label, $matches)) {
      return strtolower(trim($matches[1]));
    }
    return NULL;

  }

}
