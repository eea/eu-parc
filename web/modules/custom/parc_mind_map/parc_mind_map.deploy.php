<?php

/**
 * @file
 * Deploy hooks for the Parc Mind Map module.
 */

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\menu_link_content\Entity\MenuLinkContent;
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

/**
 * Turn "What we do" into "About PARC" with "What we do" and "About us" columns.
 */
function parc_mind_map_deploy_about_parc_menu() {
  $storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
  $load = fn ($uuid) => current($storage->loadByProperties(['uuid' => $uuid]));
  $top = $load('382e8750-0308-42db-bfda-5b57ff62fc98');
  $about_us = $load('00dc0524-a390-4ec0-937d-c03ed9c371cc');
  assert($top && $about_us);

  // Disabled first children mirror their parent's title, like News & events.
  $top->set('title', 'About PARC')->save();
  $load('d5100be4-dc08-49e4-b341-dc6b2a447e12')->set('title', 'About PARC')->save();

  $columns = [
    'What we do' => [$top, 'd5100be4-dc08-49e4-b341-dc6b2a447e12', 'entity:node/6'],
    'About us' => [$about_us, '22e74093-1ec1-486d-96a4-e5cb78aebb44', 'entity:node/9'],
  ];
  $weight = -49;
  foreach ($columns as $title => [$old_parent, $placeholder, $uri]) {
    $children = $storage->loadByProperties(['parent' => $old_parent->getPluginId()]);
    $column = MenuLinkContent::create([
      'menu_name' => 'main',
      'title' => $title,
      'link' => [
        'uri' => $uri,
        'options' => ['attributes' => ['data-enable-ajax' => 'false']],
      ],
      'parent' => $top->getPluginId(),
      'weight' => $weight++,
    ]);
    $column->save();
    foreach ($children as $child) {
      if ($child->uuid() !== $placeholder) {
        $child->set('parent', $column->getPluginId())->save();
      }
    }
  }

  $load('22e74093-1ec1-486d-96a4-e5cb78aebb44')->delete();
  $about_us->delete();
}

/**
 * Link the knowledge map page at the end of the main and footer menus.
 */
function parc_mind_map_deploy_knowledge_map_menu_links() {
  $links = [
    'main' => ['Map', -78],
    'footer-park' => ['PARC Knowledge Map', -41],
  ];
  foreach ($links as $menu => [$title, $weight]) {
    MenuLinkContent::create([
      'menu_name' => $menu,
      'title' => $title,
      'link' => [
        'uri' => 'internal:/parc-knowledge-map',
        'options' => ['attributes' => ['data-enable-ajax' => 'false']],
      ],
      'weight' => $weight,
    ])->save();
  }
}

/**
 * Mirror the main menu's "What we do" and "About us" links in the footer.
 */
function parc_mind_map_deploy_footer_about_parc_links() {
  $storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
  $load = fn ($uuid) => current($storage->loadByProperties(['uuid' => $uuid]));

  // Footer parent => a main menu link whose enabled siblings get copied.
  $sections = [
    'e3d09912-150d-4bd7-a3ce-180a046290a7' => '83839377-b5e5-410e-8e76-e095db79889f',
    'de328404-cf24-4d14-891a-db6e8673a3c3' => '9d269323-e957-4d19-865f-3558a1fccb42',
  ];
  $weight = -51;
  foreach ($sections as $parent_uuid => $sibling_uuid) {
    $parent = $load($parent_uuid);
    $parent->set('weight', $weight++)->save();
    $siblings = $storage->loadByProperties([
      'menu_name' => 'main',
      'parent' => $load($sibling_uuid)->getParentId(),
      'enabled' => 1,
    ]);
    foreach ($siblings as $sibling) {
      MenuLinkContent::create([
        'menu_name' => 'footer-park',
        'title' => $sibling->getTitle(),
        'link' => [
          'uri' => $sibling->get('link')->uri,
          'options' => ['attributes' => ['data-enable-ajax' => 'false']],
        ],
        'parent' => $parent->getPluginId(),
        'weight' => $sibling->getWeight(),
      ])->save();
    }
  }
}
