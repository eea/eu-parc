<?php

namespace Drupal\parc_mind_map;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\State\StateInterface;

/**
 * Keeps the two JSON files of the key messages map in the state storage.
 *
 * The files go straight to the "state" collection: the state service caches
 * every value it reads or writes, and loads that cache on each request.
 */
class KeyMessagesMapStorage {

  const CACHE_TAG = 'parc_mind_map:kmm';

  public function __construct(
    protected KeyValueFactoryInterface $keyValue,
    protected StateInterface $state,
    protected CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    protected TimeInterface $time,
  ) {}

  /**
   * Stores both files, as JSON strings, and a description of them.
   */
  public function save(string $data, string $latents): void {
    $this->keyValue->get('state')->setMultiple([
      'parc_mind_map.kmm.data' => $data,
      'parc_mind_map.kmm.latents' => $latents,
    ]);
    $meta = json_decode($data, TRUE)['layout']['meta'];
    $this->state->set('parc_mind_map.kmm.info', [
      'version' => substr(hash('sha256', $data . $latents), 0, 10),
      'items' => count($meta['ids']),
      'created' => $meta['created'] ?? '',
      'uploaded' => $this->time->getRequestTime(),
    ]);
    $this->cacheTagsInvalidator->invalidateTags([static::CACHE_TAG]);
  }

  /**
   * Returns a stored file ("data" or "latents") as a JSON string.
   */
  public function getFile(string $file): ?string {
    return $this->keyValue->get('state')->get("parc_mind_map.kmm.$file");
  }

  /**
   * Returns the description of the stored files, NULL when there are none.
   */
  public function getInfo(): ?array {
    return $this->state->get('parc_mind_map.kmm.info');
  }

}
