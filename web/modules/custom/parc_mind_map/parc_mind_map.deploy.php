<?php

/**
 * @file
 * Deploy hooks for the Parc Mind Map module.
 */

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;

/**
 * Create the /parc-knowledge-map page.
 */
function parc_mind_map_deploy_key_messages_map_page() {
  $alias = '/parc-knowledge-map';
  if (\Drupal::service('path_alias.manager')->getPathByAlias($alias) !== $alias) {
    return "$alias already exists.";
  }

  $component = new SectionComponent(\Drupal::service('uuid')->generate(), 'content', [
    'id' => 'parc_key_messages_map',
    'label' => 'Key messages map',
    'label_display' => 0,
    'provider' => 'parc_mind_map',
  ]);
  $styles = ['container_fluid', 'no_paddings', 'remove_horizontal_paddings', 'remove_vertical_paddings'];
  Node::create([
    'type' => 'page',
    'title' => 'PARC Knowledge Map',
    'uid' => 1,
    'status' => 1,
    'field_custom_classes' => 'key-messages-map-page',
    'path' => ['alias' => $alias, 'pathauto' => 0],
    'layout_builder__layout' => [
      new Section('layout_onecol', [
        'label' => '',
        'layout_builder_styles_style' => array_combine($styles, $styles),
      ], [$component]),
    ],
  ])->save();
}
