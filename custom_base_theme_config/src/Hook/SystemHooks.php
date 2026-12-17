<?php

namespace Drupal\custom_base_theme_config\Hook;

use Drupal\Core\Entity\Display\EntityFormDisplayInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\custom_base_theme_config\Form\CustomBaseThemeConfigForm;
use Drupal\custom_base_theme_config\Utils\AlterColorFieldsToAddThemeColors;

class SystemHooks {

  /**
   * Implements hook_preprocess_HOOK() for html templates.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    /** @var \Drupal\custom_base_theme_config\Service\ThemeCssVariableGenerator $themeCssService */
    $themeCssService = \Drupal::service('custom_base_theme_config.theme_css_variables');
    $themeCssService->addConfigurableThemeColorsToVariables($variables);

    // Generate and attach CSS for primary collor palette.
    $prime_cp = \Drupal::config('custom_base_theme_config.settings')->get('color_palette.primary_color');
    if (!empty($prime_cp)) {
      $css = $themeCssService->generateBootstrapOverridesCss($prime_cp);
      $variables['#attached']['html_head'][] = [
        [
          '#tag' => 'style',
          '#value' => $css,
        ],
        'custom-base-theme-config-bootstrap-overrides',
      ];
    }

  }

  /**
   * Implements hook_library_info_alter().
   *
   * Adds stylesheets to the ckeditor5 library if the ckeditor5 module is
   * enabled.
   *
   * @param array $libraries
   *   The libraries to alter.
   * @param string $extension
   *   The name of the extension that provides the library.
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(&$libraries, $extension): void {
    if ($extension === 'ckeditor5') {
      if (empty($libraries['internal.drupal.ckeditor5.stylesheets'])) {
        return;
      }

      // Do not preprocess dynamically generated CSS.
      $libraries['internal.drupal.ckeditor5.stylesheets']['css']['theme']['/assets/css/theme-css-variables.css'] = [
        'preprocess' => FALSE,
        'minified' => TRUE,
      ];
    }
  }

  /**
   * Implements hook_form_system_theme_settings_alter().
   *
   * Replaces the system theme settings form with the
   * CustomBaseThemeConfigForm.
   *
   * @param array $form
   *   The form to alter.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param string|null $form_id
   *   The ID of the form being altered.
   */
  #[Hook('form_system_theme_settings_alter')]
  public function formSystemThemeSettingsAlter(
    &$form,
    FormStateInterface $form_state,
    $form_id = NULL,
  ): void {
    $system_theme_form = $form_state->getBuildInfo()['callback_object'];
    if ($system_theme_form instanceof CustomBaseThemeConfigForm || (isset($form['config_key']) && $form['config_key']["#value"] !== 'custom_base_theme.settings')) {
      return;
    }

    $form_object = \Drupal::formBuilder()->getForm(CustomBaseThemeConfigForm::class);
    $form = $form_object;
  }

  /**
   * Implements hook_entity_form_display_alter().
   *
   * Adds theme colors from color palette configuration to specified
   * color field widgets.
   *
   * @param \Drupal\Core\Entity\Display\EntityFormDisplayInterface $form_display
   *   The form display.
   * @param array $context
   *   An associative array containing:
   *   - entity_type: The entity type, e.g., 'node', 'paragraph'.
   *   - bundle: The bundle, e.g., 'article', 'legacy_banner'.
   *   - form_mode: The form mode, e.g. 'default', 'inline'.
   */
  #[Hook('entity_form_display_alter')]
  public function entityFormDisplayAlter(EntityFormDisplayInterface $form_display, array $context): void {
    $config = \Drupal::config('custom_base_theme_config.settings');
    AlterColorFieldsToAddThemeColors::applyColorsToFormDisplay($config, $form_display, $context);
  }

}
