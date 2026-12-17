<?php

namespace Drupal\custom_base_theme_config\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\Extension\ThemeSettingsProvider;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\custom_base_theme_config\Service\ThemeCssVariableGenerator;
use Drupal\custom_base_theme_config\Utils\ColorHelper;
use Drupal\system\Form\ThemeSettingsForm;
use Symfony\Component\DependencyInjection\ContainerInterface;

class CustomBaseThemeConfigForm extends ThemeSettingsForm {

  use StringTranslationTrait;

  public const array CONFIGURABLE_COLOR_INPUTS = [
    'primary_color',
    'background_color',
    'text_color',
    'link_color',
    'link_hover_color',
    'heading_color',
    'secondary_background_color',
    'secondary_background_text_color',
    'secondary_background_link_color',
    'secondary_background_link_hover_color',
    'secondary_background_heading_color',
    'input_background_color',
    'section_content_color',
    'header_color',
    'navigation_link_color',
    'navigation_link_hover_color',
    'navigation_dropdown_link_color',
    'navigation_dropdown_link_hover_color',
    'navigation_dropdown_background_color',
    'card_background_color',
    'card_text_color',
    'legacy_card_background_color',
    'legacy_card_text_color',
    'footer_color',
    'footer_section_color',
    'footer_text_color',
    'footer_link_color',
    'footer_link_hover_color',
    'footer_heading_color',
  ];

  /**
   * Deliver a list of font family options.
   */
  public const array FONT_FAMILY_OPTIONS = [
    'default' => [
      'label' => 'Default Bootstrap',
      'preload_paths' => [],
    ],
    'kievitweb' => [
      'label' => 'Kievit Web',
      'preload_paths' => [
        'public/fonts/KievitWeb.woff',
      ],
    ],
    'neueplak' => [
      'label' => 'Neue Plak',
      'preload_paths' => [
        'public/fonts/NeuePlakText-Regular.ttf',
      ],
    ],
    'nunito' => [
      'label' => 'Nunito',
      'preload_paths' => [
        'public/fonts/Nunito-Regular.ttf',
      ],
    ],
  ];

  /**
   * @var \Drupal\custom_base_theme_config\Service\ThemeCssVariableGenerator
   *   The theme CSS variable generator service.
   */
  protected ThemeCssVariableGenerator $themeCssVariableGenerator;

  /**
   * Constructs a ThemeSettingsForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler instance to use.
   * @param \Drupal\Core\Extension\ThemeHandlerInterface $theme_handler
   *   The theme handler.
   * @param \Symfony\Component\Mime\MimeTypeGuesserInterface $mime_type_guesser
   *   The MIME type guesser instance to use.
   * @param \Drupal\Core\Theme\ThemeManagerInterface $theme_manager
   *   The theme manager.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   The file system.
   * @param \Drupal\Core\Extension\ThemeSettingsProvider $themeSettingsProvider
   *   The theme settings helper service.
   * @param \Drupal\custom_base_theme_config\Service\ThemeCssVariableGenerator $theme_css_variable_generator
   *   The theme CSS variable generator service.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typedConfigManager,
    ModuleHandlerInterface $module_handler,
    ThemeHandlerInterface $theme_handler,
    $mime_type_guesser,
    ThemeManagerInterface $theme_manager,
    FileSystemInterface $file_system,
    protected ThemeSettingsProvider $themeSettingsProvider,
    ThemeCssVariableGenerator $theme_css_variable_generator,
  ) {
    parent::__construct($config_factory, $typedConfigManager, $module_handler,
      $theme_handler, $mime_type_guesser, $theme_manager, $file_system, $themeSettingsProvider);

    $this->themeCssVariableGenerator = $theme_css_variable_generator;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('module_handler'),
      $container->get('theme_handler'),
      $container->get('file.mime_type.guesser'),
      $container->get('theme.manager'),
      $container->get('file_system'),
      $container->get(ThemeSettingsProvider::class),
      $container->get('custom_base_theme_config.theme_css_variables')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(
    array $form,
    FormStateInterface $form_state,
    $theme = '',
  ): array {
    $form = parent::buildForm($form, $form_state, $theme);
    $module_config = $this->configFactory->get('custom_base_theme_config.settings');
    $theme_config = $this->configFactory->get('custom_base_theme.settings');
    /*
     * Move default theme settings to bottom.
     */
    $form['logo']['#weight'] = 97;
    $form['favicon']['#weight'] = 98;
    $form['theme_settings']['#open'] = FALSE;
    $form['theme_settings']['#weight'] = 99;

    // Color selection.
    $form['custom_base_theme_color'] = [
      '#type' => 'details',
      '#title' => $this->t('Color Settings'),
      '#open' => TRUE,
    ];

    // Theme mode (light/dark).
    $form['custom_base_theme_color']['theme_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Theme mode'),
      '#description' => $this->t('Select the theme mode for the website.'),
      '#options' => [
        'light' => $this->t('Light'),
        'dark' => $this->t('Dark'),
      ],
      '#default_value' => $theme_config->get('theme_mode') ?? 'light',
    ];

    $allow_custom = $module_config->get('allow_custom_color_selection') ?? TRUE;

    // Color inputs.
    foreach (self::CONFIGURABLE_COLOR_INPUTS as $input) {
      $palette = $this->getColorListOptionsFor($input);

      $label = ucwords(str_replace('_', ' ', $input));

      $form['custom_base_theme_color']["palette_$input"] = [
        '#type' => 'radios',
        '#title' => $this->t('@label', ['@label' => $label]),
        '#options' => ColorHelper::buildRadioOptionsFromColors($palette, $allow_custom),
        '#default_value' => $this->getColorSettingPaletteInputValue($input),
        '#attributes' => [
          'data-custom-base-theme-config-color-palette' => 'true',
          'data-custom-base-theme-config-color-field-name' => $input,
        ],
        '#after_build' => [
          [$this, 'addDataCustomBaseThemeConfigColorAttributes'],
        ],

      ];

      $form['custom_base_theme_color'][$input . '_group'] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Custom @label', ['@label' => $label]),
        '#states' => [
          'visible' => [
            ':input[name="palette_' . $input . '"]' => ['value' => 'custom'],
          ],
        ],
        '#attributes' => [
          'data-custom-base-theme-config-color-group' => TRUE,
        ],

      ];

      $form['custom_base_theme_color'][$input . '_group'][$input . '_picker'] = [
        '#type' => 'color',
        '#placeholder' => '#777777',
        '#attributes' => [
          'data-custom-base-theme-config-color-picker' => 'true',
          'data-custom-base-theme-config-color-field-name' => $input,
        ],
        '#default_value' => $theme_config->get($input . '_picker') ?? $theme_config->get($input) ?? '#777777',
      ];

      $form['custom_base_theme_color'][$input] = [
        '#type' => 'textfield',
        '#placeholder' => "#777777",
        '#maxlength' => 7,
        '#size' => 7,
        '#title' => $this->t('Custom @label', ['@label' => $label]),
        '#title_display' => 'invisible',
        '#default_value' => $theme_config->get($input),
        '#group' => $input . '_group',
        '#attributes' => [
          'pattern' => '^#[a-fA-F0-9]{6}',
        ],
      ];
    }
    $form['#attached']['library'][] = 'custom_base_theme_config/admin_theme_settings';
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => $this->themeCssVariableGenerator->buildCssVariablesForThemeSettingsAdmin(),
        '#attributes' => ['type' => 'text/css'],
      ],
      'custom_base_theme_admin_inline_styles',
    ];

    // Font settings.
    $form['custom_base_theme_font'] = [
      '#type' => 'details',
      '#title' => $this->t('Font Settings'),
      '#open' => TRUE,
    ];

    $form['custom_base_theme_font']['font_family'] = [
      '#type' => 'select',
      '#title' => $this->t('Font Family'),
      '#options' => $this->getFontListOptions(),
      '#default_value' => $theme_config->get('font_family') ?? 'default',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(
    array &$form,
    FormStateInterface $form_state,
  ): void {
    $theme_settings = $this->configFactory->getEditable('custom_base_theme.settings');

    $theme_settings
      ->set('theme_mode', $form_state->getValue('theme_mode'));
    $form_state->unsetValue('theme_mode');

    foreach (self::CONFIGURABLE_COLOR_INPUTS as $input) {
      $theme_settings->set($input, $form_state->getValue($input));
      $form_state->unsetValue($input);
      $form_state->unsetValue('palette_' . $input);
      $form_state->unsetValue($input . '_picker');
    }

    $theme_settings
      ->set('font_family', $form_state->getValue('font_family'));
    $form_state->unsetValue('font_family');

    $theme_settings->save();

    parent::submitForm($form, $form_state);

    Cache::invalidateTags(Cache::buildTags('custom_base_theme_config',
      ['theme_css_variables']));
  }

  public function addDataCustomBaseThemeConfigColorAttributes(array $element): array {
    foreach (Element::children($element) as $key) {
      $label = $element[$key]['#title'] ?? '';
      $element[$key]['#attributes']['data-custom-base-theme-config-color'] = ColorHelper::extractColorNameFromLabel($label);
      $element[$key]['#attributes']['data-custom-base-theme-config-color-hex'] = ColorHelper::extractHexFromLabel($label);
    }

    return $element;
  }

  public function getColorSettingPaletteInputValue(string $input): string {
    $config = $this->configFactory->get('custom_base_theme.settings');
    $config_value = $config->get($input);
    if (!$config_value) {
      return "";
    }

    $color_options = $this->getColorListOptionsFor($input);
    $color_name = $config_value;
    if ($config_value[0] === '#') {
      $color_name = array_search($config_value, $color_options) ?: 'custom';
    }

    return $color_name;
  }

  public function getColorListOptionsFor(
    string $input,
    string $fallback_color_palette = 'default',
  ): array {
    $config = $this->configFactory->get('custom_base_theme_config.settings');
    $palette = $config->get("color_palette.$input");
    if (empty($palette)) {
      $palette = $config->get("color_palette.$fallback_color_palette");
    }
    return $palette ?? [];

  }

  /**
   * Returns the list of available font options.
   */
  public function getFontListOptions(): array {
    return array_combine(
      array_keys(self::FONT_FAMILY_OPTIONS),
      array_column(self::FONT_FAMILY_OPTIONS, 'label')
    );
  }

  /**
   * Returns the list of preload paths for a given font key.
   *
   * @param string $font_key
   *   The font family for which to retrieve the preload paths.
   */
  public static function getPreloadFontPaths($font_key): array {
    return self::FONT_FAMILY_OPTIONS[$font_key]['preload_paths'] ?? [];
  }

}
