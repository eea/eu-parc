<?php

namespace Drupal\parc_mind_map\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Url;
use Drupal\parc_mind_map\KeyMessagesMapStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block to display the key messages map.
 *
 * The map's styles and element ids are global, so it runs in an iframe.
 *
 * @Block(
 *   id = "parc_key_messages_map",
 *   admin_label = @Translation("Key messages map"),
 *   category = @Translation("PARC"),
 * )
 */
class KeyMessagesMapBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected KeyMessagesMapStorage $storage) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('parc_mind_map.kmm_storage'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = ['#cache' => ['tags' => [KeyMessagesMapStorage::CACHE_TAG]]];
    if (!$this->storage->getInfo()) {
      return $build;
    }

    // The script sets the src, to pass on the query string of the page.
    $build['map'] = [
      '#type' => 'html_tag',
      '#tag' => 'iframe',
      '#attributes' => [
        'class' => ['key-messages-map'],
        'title' => $this->t('Key messages map'),
        'data-src' => Url::fromRoute('parc_mind_map.kmm')->toString(),
      ],
      '#attached' => ['library' => ['parc_mind_map/key_messages_map']],
    ];
    return $build;
  }

}
