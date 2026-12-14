<?php

namespace Drupal\parc_mind_map\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Http\Exception\CacheableNotFoundHttpException;
use Drupal\Core\Url;
use Drupal\parc_mind_map\KeyMessagesMapStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Serves the key messages map page and its data.
 */
class KeyMessagesMapController extends ControllerBase {

  public function __construct(
    protected KeyMessagesMapStorage $storage,
    protected ModuleExtensionList $moduleList,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('parc_mind_map.kmm_storage'),
      $container->get('extension.list.module'),
    );
  }

  /**
   * Returns kmm/index.html, pointed at the module's config and stored data.
   */
  public function page(): CacheableResponse {
    $info = $this->storage->getInfo();
    if (!$info) {
      throw new CacheableNotFoundHttpException($this->cacheability());
    }

    $path = $this->moduleList->getPath('parc_mind_map') . '/kmm';
    $config = base_path() . "$path/config.js?v=" . hash_file('crc32b', "$path/config.js");
    $files = [];
    foreach (['data', 'latents'] as $file) {
      $files[$file] = Url::fromRoute('parc_mind_map.kmm_file', ['file' => $file], [
        'query' => ['v' => $info['version']],
      ])->toString(TRUE)->getGeneratedUrl();
    }

    // The loader asks for files until the data arrives: show a spinner instead,
    // and keep only its errors.
    $style = <<<'HTML'
    <style>
    .loader .box > :not(#loaderMsg), .loader:not(:has(.err)) .box { display: none; }
    .loader:not(:has(.err))::after {
      content: "";
      width: 40px;
      height: 40px;
      border: 3px solid color-mix(in srgb, var(--ink) 20%, transparent);
      border-top-color: var(--ink);
      border-radius: 50%;
      animation: loader-spin 0.8s linear infinite;
    }
    @keyframes loader-spin { to { transform: rotate(1turn); } }
    </style>
    HTML;
    $html = preg_replace(
      ['~<script src="config\.js[^"]*">~', '~window\.KMM_FILES = \{[^}]*\};~', '~</head>~'],
      ['<script src="' . $config . '">', 'window.KMM_FILES = ' . json_encode($files) . ';', "$style</head>"],
      file_get_contents("$path/index.html"), 1, $count
    );
    assert($count === 3, 'kmm/index.html no longer loads its files the way this expects.');

    return $this->respond($html, 'text/html; charset=utf-8');
  }

  /**
   * Returns one of the stored JSON files.
   */
  public function file(string $file): CacheableResponse {
    $json = $this->storage->getFile($file);
    if ($json === NULL) {
      throw new CacheableNotFoundHttpException($this->cacheability());
    }
    return $this->respond($json, 'application/json');
  }

  /**
   * Builds a response that is cached until new files are uploaded.
   */
  protected function respond(string $content, string $type): CacheableResponse {
    $response = new CacheableResponse($content, 200, [
      'Content-Type' => $type,
      'X-Robots-Tag' => 'noindex',
    ]);
    return $response->addCacheableDependency($this->cacheability());
  }

  /**
   * Returns the cacheability shared by all responses.
   */
  protected function cacheability(): CacheableMetadata {
    return (new CacheableMetadata())->setCacheTags([KeyMessagesMapStorage::CACHE_TAG]);
  }

}
