<?php

namespace Drupal\custom_base_theme_config\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

class ColorPaletteConfigForm extends ConfigFormBase {

  public const array RESERVED_KEYS = [
    'primary',
    'secondary',
    'success',
    'warning',
    'danger',
    'info',
    'light',
    'dark',
    'body',
    'muted',
  ];

  public function getFormId(): string {
    return 'custom_base_theme_color_palette_form';
  }

  protected function getEditableConfigNames(): array {
    return ['custom_base_theme_config.settings'];
  }

  public function getPaletteKeys(): array {
    $system_keys = ['default'];
    $keys = array_merge($system_keys, CustomBaseThemeConfigForm::CONFIGURABLE_COLOR_INPUTS);

    $labels = [];
    foreach ($keys as $key) {
      $labels[$key] = ucwords(str_replace('_', ' ', $key));
    }

    return $labels;
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('custom_base_theme_config.settings');

    // Vertical Tabs container.
    $form['tabs'] = [
      '#type' => 'vertical_tabs',
    ];
    // Settings tab.
    $form['settings_tab'] = [
      '#type' => 'details',
      '#title' => $this->t('Settings'),
      '#group' => 'tabs',
    ];

    $form['settings_tab']['allow_custom_color_selection'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow custom color input'),
      '#description' => $this->t('If checked, editors can input custom HEX values outside the predefined palettes.'),
      '#default_value' => $config->get('allow_custom_color_selection') ?? TRUE,
    ];

    // Color Palette tab.
    $form['palette_tab'] = [
      '#type' => 'details',
      '#title' => $this->t('Color Palette'),
      '#group' => 'tabs',
    ];

    foreach ($this->getPaletteKeys() as $key => $label) {
      $existing_palette = $config->get("color_palette.$key") ?? [];

      $lines = [];
      foreach ($existing_palette as $name => $hex) {
        $lines[] = "$name|$hex";
      }

      $description = $this->t('Enter one color per line as key|#hexcode. Example: <code>primary|#ff6600</code>');
      if ($key !== 'default') {
        $description .= ' ' . $this->t('If left empty, this palette will use the <em>default</em> color settings.');
      }

      $form['palette_tab'][$key] = [
        '#type' => 'details',
        '#title' => $this->t('@label Palette', [
          '@label' => $label,
        ]),
        '#open' => FALSE,
      ];

      $form['palette_tab'][$key]["{$key}_textarea"] = [
        '#type' => 'textarea',
        '#title' => $this->t('Define colors for @label', ['@label' => $label]),
        '#description' => $description,
        '#default_value' => implode("\n", $lines),
        '#rows' => 8,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function validateForm(
    array &$form,
    FormStateInterface $form_state,
  ): void {
    foreach ($this->getPaletteKeys() as $palette => $_) {
      $raw = trim($form_state->getValue("{$palette}_textarea"));
      $lines = array_filter(explode("\n", $raw));
      $parsed = [];
      $normalized_keys = [];

      $seen_hex = [];
      foreach ($lines as $line) {
        if (!str_contains($line, '|')) {
          $form_state->setErrorByName($palette,
            $this->t('Each line in %label must be key|#hex.',
              ['%label' => $palette]));
          continue;
        }
        [$color_key, $hex] = array_map('trim', explode('|', $line, 2));
        if (!preg_match('/^#[a-fA-F0-9]{6}$/', $hex)) {
          $form_state->setErrorByName($palette,
            $this->t('Invalid hex for %key in %label.',
              ['%key' => $color_key, '%label' => $palette]));
        }
        if (in_array(strtolower($hex), $seen_hex)) {
          $form_state->setErrorByName($palette,
            $this->t('Duplicate hex value %hex in %label. Each color must be unique.', [
              '%hex' => $hex,
              '%label' => $palette,
            ]));
          break;
        }
        $seen_hex[] = strtolower($hex);

        $norm_key = preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace([' ', '_'], '-', $color_key)));
        if (in_array($norm_key, $normalized_keys)) {
          $form_state->setErrorByName($palette,
            $this->t("Duplicate color key ‘@key’ after normalization. Keys must be unique.", ['@key' => $color_key]));
        }
        if (in_array($norm_key, self::RESERVED_KEYS)) {
          $form_state->setErrorByName($palette,
            $this->t("Color key ‘@key’ is reserved and cannot be used.", ['@key' => $color_key]));
        }
        $normalized_keys[] = $norm_key;
        $parsed[$color_key] = $hex;
      }

      $form_state->setValue("{$palette}_textarea", $parsed);
    }
  }

  public function submitForm(
    array &$form,
    FormStateInterface $form_state,
  ): void {
    $config = $this->configFactory->getEditable('custom_base_theme_config.settings');

    foreach ($this->getPaletteKeys() as $palette => $_) {
      $parsed = $form_state->getValue("{$palette}_textarea");
      $config->set("color_palette.$palette", $parsed);
    }
    $config->set('allow_custom_color_selection', $form_state->getValue('allow_custom_color_selection'));
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
