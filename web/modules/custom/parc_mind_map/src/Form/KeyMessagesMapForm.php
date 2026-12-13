<?php

namespace Drupal\parc_mind_map\Form;

use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\ByteSizeMarkup;
use Drupal\Core\Url;
use Drupal\parc_mind_map\KeyMessagesMapStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Uploads the two JSON files the key messages map is drawn from.
 */
class KeyMessagesMapForm extends FormBase {

  public function __construct(
    protected KeyMessagesMapStorage $storage,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('parc_mind_map.kmm_storage'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'parc_mind_map_key_messages_map';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $info = $this->storage->getInfo();
    $form['info'] = [
      '#type' => 'item',
      '#title' => $this->t('Current data'),
      '#markup' => $info
        ? $this->t('@items items, generated @created, uploaded @uploaded.', [
          '@items' => $info['items'],
          '@created' => $info['created'],
          '@uploaded' => $this->dateFormatter->format($info['uploaded'], 'short'),
        ])
        : $this->t('None: the map is not displayed.'),
    ];
    foreach (['data', 'latents'] as $file) {
      $form[$file] = [
        '#type' => 'file',
        '#title' => "$file.json",
        '#attributes' => ['accept' => '.json'],
        '#description' => $info
          ? $this->t('Stored: <a href=":url" target="_blank">@file.json</a> (@size). Choose a file only to replace it.', [
            ':url' => Url::fromRoute('parc_mind_map.kmm_file', ['file' => $file], [
              'query' => ['v' => $info['version']],
            ])->toString(),
            '@file' => $file,
            '@size' => ByteSizeMarkup::create(strlen($this->storage->getFile($file))),
          ])
          : $this->t('Nothing stored yet.'),
      ];
    }
    $form['help'] = [
      '#markup' => $this->t('Upload both files together, from the same kmm.zip release.'),
    ];
    $form['actions'] = [
      '#type' => 'actions',
      'submit' => [
        '#type' => 'submit',
        '#value' => $this->t('Save'),
        '#button_type' => 'primary',
      ],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $uploads = $this->getRequest()->files->get('files', []);
    $json = $decoded = [];
    foreach (['data', 'latents'] as $file) {
      $upload = $uploads[$file] ?? NULL;
      if (!$upload) {
        $form_state->setErrorByName($file, $this->t('Choose the @file.json file.', ['@file' => $file]));
        continue;
      }
      if (!$upload->isValid()) {
        $form_state->setErrorByName($file, $upload->getErrorMessage());
        continue;
      }
      $json[$file] = $upload->getContent();
      $decoded[$file] = json_decode($json[$file], TRUE);
    }
    if (count($json) < 2) {
      return;
    }

    $meta = $decoded['data']['layout']['meta'] ?? [];
    if (empty($meta['ids']) || empty($meta['arrays']) || empty($decoded['data']['layout']['arrays'])) {
      $form_state->setErrorByName('data', $this->t('This is not a data.json file of the map.'));
      return;
    }
    $latents = $decoded['latents'];
    if (empty($latents['ids']) || empty($latents['dim']) || count($latents['vectors'] ?? []) !== count($latents['ids'])) {
      $form_state->setErrorByName('latents', $this->t('This is not a latents.json file of the map.'));
      return;
    }
    if ($latents['dim'] !== $meta['latent_dim'] || array_diff($meta['ids'], $latents['ids'])) {
      $form_state->setErrorByName('latents', $this->t('The two files are not from the same release.'));
      return;
    }
    $form_state->set('json', $json);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $json = $form_state->get('json');
    $this->storage->save($json['data'], $json['latents']);
    $this->messenger()->addStatus($this->t('The key messages map has been updated.'));
  }

}
