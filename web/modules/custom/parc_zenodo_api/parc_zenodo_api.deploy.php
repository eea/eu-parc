<?php

/**
 * @file
 * Deploy hooks for parc_zenodo_api.
 */

/**
 * Filter the descriptions of the unpublished Zenodo imports.
 *
 * They were imported as full_html; published ones were reviewed and keep it.
 */
function parc_zenodo_api_deploy_restrict_unpublished_imports() {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  $nids = $storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'publications')
    ->condition('status', 0)
    ->condition('field_zenodo_id', NULL, 'IS NOT NULL')
    ->condition('body.format', 'full_html')
    ->execute();
  foreach ($storage->loadMultiple($nids) as $node) {
    $node->body->format = 'restricted_html';
    $node->setSyncing(TRUE);
    $node->save();
  }
  return t('@count publications now use restricted_html.', ['@count' => count($nids)]);
}
