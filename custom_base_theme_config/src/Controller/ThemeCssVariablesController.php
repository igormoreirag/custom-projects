<?php

namespace Drupal\custom_base_theme_config\Controller;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\custom_base_theme_config\Service\ThemeCssVariableGenerator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

class ThemeCssVariablesController extends ControllerBase {

  public function __construct(
    protected readonly ThemeCssVariableGenerator $themeCssService,
  ) {
  }

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('custom_base_theme_config.theme_css_variables')
    );
  }

  /**
   * Render the output of the custom theme CSS variables.
   *
   * @return Symfony\Component\HttpFoundation\Response
   *   The rendered CSS response.
   */
  public function render(): Response {

    // Output the root block.
    $css = ":root {\n";
    $css .= $this->themeCssService->buildCssVariablesForConfigurableThemeColors();
    $css .= $this->themeCssService->buildCssVariablesForConfigurableThemeFonts();
    $css .= "}\n\n";

    // Additional CSS classes for configurable theme colors.
    $css .= $this->themeCssService->buildCssClassesForConfigurableThemeColors();

    $response = new CacheableResponse($css, 200,
      ['Content-Type' => 'text/css']);
    $response->getCacheableMetadata()->addCacheTags(Cache::buildTags('custom_base_theme_config', ['theme_css_variables']));
    $response->getCacheableMetadata()->setCacheMaxAge(31536000);

    return $response;
  }

}
