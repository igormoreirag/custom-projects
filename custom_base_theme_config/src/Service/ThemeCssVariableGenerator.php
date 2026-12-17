<?php

namespace Drupal\custom_base_theme_config\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\custom_base_theme_config\Form\CustomBaseThemeConfigForm;
use Drupal\custom_base_theme_config\Utils\ColorHelper;

class ThemeCssVariableGenerator {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {
  }

  /**
   * Builds scoped color variables for admin preview palette swatches.
   */
  public function buildCssVariablesForThemeSettingsAdmin(): string {
    $color_palettes = $this->configFactory
      ->get('custom_base_theme_config.settings')
      ->get('color_palette') ?? [];

    $css = '';
    foreach ($color_palettes as $colors) {
      foreach ($colors as $name => $hex) {
        $rgb = ColorHelper::hexToRgb($hex);
        $css .= <<<CSS
      [data-custom-base-theme-config-color="{$name}"] {
        --custom-base-theme-config-color-primary: {$hex};
        --custom-base-theme-config-color-primary-rgb: {$rgb};
      }

CSS;
      }
    }

    return $css;
  }

  /**
   * Returns the full root CSS block with custom_base_theme_config_* theme variable declarations.
   *
   * @return string
   *   CSS string to be injected dynamically.
   */
  public function buildCssVariablesForConfigurableThemeColors(): string {
    $theme_colors = $this->getConfigurableThemeColorsValues();

    $css = '';
    foreach ($theme_colors as $name => $value) {
      $css_variable = str_replace("_", "-", $name);
      $css .= "  --$css_variable: $value;\n";
    }

    return $css;
  }

  /**
   * Returns the full root CSS block with custom_base_theme_config_* theme variable declarations.
   *
   * @return string|null
   *   CSS string to be injected dynamically.
   */
  public function buildCssVariablesForConfigurableThemeFonts(): string|null {
    $font_setting = $this->configFactory
      ->get('custom_base_theme.settings')
      ->get('font_family');

    if (!$font_setting || $font_setting === 'default') {
      return NULL;
    }

    return "  --custom-base-theme-config-body-font-family: $font_setting;\n";
  }

  /**
   * Generates CSS classes for configurable theme colors.
   *
   * @return string|null
   *   CSS string to be injected dynamically.
   */
  public function buildCssClassesForConfigurableThemeColors(): string|null {
    $prime_palette = $this->configFactory
      ->get('custom_base_theme_config.settings')
      ->get('color_palette.primary_color') ?? [];

    if (!empty($prime_palette)) {
      $css = '';

      foreach (array_keys($prime_palette) as $name) {
        $css_variable = str_replace("_", "-", $name);
        $css .= ".text-$css_variable { color: var(--custom-base-theme-config-color-$css_variable) !important; }\n";
      }

      return $css;
    }

    return NULL;
  }

  /**
   * Adds theme variables to the template $variables array.
   */
  public function addConfigurableThemeColorsToVariables(
    array &$variables,
  ): void {
    $variables['html_attributes']['data-bs-theme'] = theme_get_setting('theme_mode', 'custom_base_theme') ?? 'light';

    foreach ($this->getConfigurableThemeColorsValues() as $color => $value) {
      $variables[$color] = $value;
    }
  }

  /**
   * Returns all configurable colors from theme settings, with RGB versions.
   */
  public function getConfigurableThemeColorsValues(): array {
    $theme_colors = [];

    foreach (CustomBaseThemeConfigForm::CONFIGURABLE_COLOR_INPUTS as $setting) {
      $color = $this->configFactory
        ->get('custom_base_theme.settings')
        ->get($setting);
      if (!$color) {
        continue;
      }
      $theme_colors['custom_base_theme_config_' . $setting] = $color;
      $theme_colors['custom_base_theme_config_' . $setting . "_rgb"] = ColorHelper::hexToRgb($color);
    }

    // Add primary color palette colors and their RGB versions.
    $prime_palette = $this->configFactory
      ->get('custom_base_theme_config.settings')
      ->get('color_palette.primary_color') ?? [];

    if (!empty($prime_palette)) {
      foreach ($prime_palette as $name => $hex) {
        $theme_colors['custom_base_theme_config_color_' . $name] = $hex;
        $theme_colors['custom_base_theme_config_color_' . $name . '_rgb'] = ColorHelper::hexToRgb($hex);
      }
    }

    return $theme_colors;
  }

  /**
   * Generates Bootstrap override CSS for --custom-base-theme-config-color-[colorname] variables.
   *
   * @param array $colorValues
   *   Array of color values keyed by color name.
   *
   * @return string
   *   CSS string to be injected dynamically.
   */
  public function generateBootstrapOverridesCss(array $colorValues): string {
    $css = '';
    foreach ($colorValues as $colorName => $colorValue) {
      $colorVar = '--custom-base-theme-config-color-' . $colorName;
      $css .= ".bg-$colorName { background-color: var($colorVar) !important; }\n";
      $css .= ".text-$colorName { color: var($colorVar) !important; }\n";
      $css .= ".border-$colorName { border-color: var($colorVar) !important; }\n";
      $css .= ".btn-$colorName { color: $colorValue; border-color: var($colorVar) !important; background-color: var($colorVar) !important; }\n";
      $css .= ".btn-$colorName:hover, .btn-$colorName:focus, .btn-$colorName:active { border-color: var($colorVar) !important; background-color: var($colorVar) !important; }\n";
      $css .= ".btn-outline-$colorName { color: var($colorVar) !important; border-color: var($colorVar) !important; }\n";
      $css .= ".btn-outline-$colorName:hover { color: $colorValue !important; background-color: var($colorVar) !important; }\n";
      $css .= ".alert-$colorName { color: $colorValue; border-color: var($colorVar) !important; background-color: var($colorVar) !important; }\n";
    }
    return $css;
  }

}
