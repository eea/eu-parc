<?php

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\pathauto\PathautoState;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\taxonomy\Entity\Term;
use Drupal\menu_link_content\Entity\MenuLinkContent;

/**
 * Create default event image.
 */
function parc_core_deploy_9001() {
  $image_path = \Drupal::service('extension.list.module')
    ->getPath('parc_core') . '/assets/default-event-image.png';

  /** @var \Drupal\Core\File\FileSystemInterface $file_system */
  $file_system = \Drupal::service('file_system');

  $destination = 'public://default-event-image.png';
  $file_system->copy($image_path, $destination, FileSystemInterface::EXISTS_REPLACE);

  $file = File::create([
    'uid' => 1,
    'filename' => 'default-event-image.png',
    'uri' => $destination,
    'status' => 1,
  ]);
  $file->save();

  $media = Media::create([
    'bundle' => 'image',
    'name' => 'Placeholder event image',
    'uuid' => '8b7d7c71-5927-4114-a87c-5c68bdea69d3',
    'field_media_image' => $file,
  ]);
  $media->save();

  $events = \Drupal::entityTypeManager()->getStorage('node')
    ->loadByProperties([
      'type' => 'events',
    ]);
  foreach ($events as $event) {
    $event->set('field_media_image', $media);
    $event->save();
  }
}

/**
 * Create default image for publication, page, landing page.
 */
function parc_core_deploy_9002() {
  $bundles = [
    'publication' => [
      'media' => '1b0167ab-b3b6-4fdc-a745-0182feabb2f4',
      'field' => 'field_cover',
      'title' => 'Publication default cover',
      'uuid' => '096ec8be-f5d2-4021-96dc-ece0243bc80d',
    ],
    'basic_page' => [
      'media' => 'ad776013-14da-4a86-ab4f-0c0ef3cecff4',
      'field' => 'field_banner',
      'title' => 'Basic page default banner',
      'uuid' => '67db440f-2181-4526-8e7e-ad1633ce9c56',
    ],
    'page' => [
      'media' => 'ad776013-14da-4a86-ab4f-0c0ef3cecff4',
      'field' => 'field_media_image',
      'title' => 'Landing page default image',
      'uuid' => '1b631bd0-31f7-4c77-b319-65c41ea6afb7',
    ],
  ];

  foreach ($bundles as $bundle => $info) {
    $media = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties([
      'uuid' => $info['media'],
    ]);

    if (empty($media)) {
      continue;
    }

    /** @var \Drupal\media\MediaInterface $media */
    $media = reset($media);

    $new_media = Media::create([
      'bundle' => 'image',
      'name' => $info['title'],
      'field_media_image' => $media->get('field_media_image')->entity,
      'uuid' => $info['uuid'],
    ]);
    $new_media->save();

    $nodes = \Drupal::entityTypeManager()->getStorage('node')->getQuery()
      ->condition('type', $bundle)
      ->accessCheck(FALSE)
      ->notExists($info['field'])
      ->execute();

    foreach ($nodes as $node) {
      $node = Node::load($node);
      if (!$node) {
        continue;
      }

      $node->set($info['field'], $new_media);
      $node->save();
    }
  }
}

/**
 * Set deliverable nodes type to deliverable type D.
 */
function parc_core_deploy_9003() {
  $nodes = \Drupal::entityTypeManager()->getStorage('node')->getQuery()
    ->condition('type', 'deliverables')
    ->accessCheck(FALSE)
    ->execute();

  foreach ($nodes as $node) {
    $node = Node::load($node);
    if (!$node) {
      continue;
    }

    $node->set('field_deliverable_type', 'D');
    $node->save();
  }
}

/**
 * Remove 'D' from deliverable order.
 */
function parc_core_deploy_9004() {
  $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('deliverables');
  foreach ($terms as $term) {
    $term = Term::load($term->tid);
    $order = $term->get('field_order')->value;
    $order = str_replace("D", "", $order);
    $term->set('field_order', $order);
    $term->save();
  }
}

/**
 * Set field_alternate_color for deliverables taxonomy.
 */
function parc_core_deploy_9005() {
  $colors = [
    '1' => [
      'color' => '#00564C',
      'alternate_color' => '#028475',
    ],
    '2' => [
      'color' => '#F98555',
      'alternate_color' => '#F49C77',
    ],
    '3' => [
      'color' => '#480363',
      'alternate_color' => '#870FB6',
    ],
    '4' => [
      'color' => '#B43D18',
      'alternate_color' => '#D97150',
    ],
    '5' => [
      'color' => '#1E2094',
      'alternate_color' => '#5658E7',
    ],
    '6' => [
      'color' => '#1B90B1',
      'alternate_color' => '#6CBFD7',
    ],
    '7' => [
      'color' => '#890223',
      'alternate_color' => '#C04B67',
    ],
    '8' => [
      'color' => '#D21A46',
      'alternate_color' => '#F57896',
    ],
    '9' => [
      'color' => '#605601',
      'alternate_color' => '#9B8D0C',
    ],
  ];

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($colors as $work_package => $settings) {
    $term = $term_storage->loadByProperties([
      'vid' => 'deliverables',
      'name' => "Work Package $work_package",
    ]);
    if (empty($term)) {
      continue;
    }

    /** @var \Drupal\taxonomy\TermInterface $term */
    $term = reset($term);
    $term->set('field_color', [
      'color' => $settings['color'],
    ]);
    $term->set('field_alternate_color', [
      'color' => $settings['alternate_color'],
    ]);
    $term->save();
  }
}

/**
 * Create lab terms.
 */
function parc_core_deploy_9006() {
  if (!Vocabulary::load('lab_types')) {
    throw new Exception('Lab types vocabulary not yet created');
  }

  $terms = [
    'PARC member' => [
      'color' => '#008475',
      'weight' => 0,
      'description' => '',
    ],
    'External laboratory' => [
      'color' => '#E45C4D',
      'weight' => 1,
      'description' => '',
    ]
  ];

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($terms as $name => $data) {
    $existing_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $name,
    ]);
    if (!empty($existing_term)) {
      continue;
    }

    $term = Term::create([
      'name' => $name,
      'description' => [
        'format' => 'full_html',
        'value' => $data['description'],
      ],
      'vid' => 'lab_types',
      'field_color' => [
        'color' => strtoupper($data['color']),
        'opacity' => NULL,
      ],
      'weight' => $data['weight'],
    ]);
    $term->save();
  }

  $terms = [
    'sampling_types' => [
      'Urine',
      'Whole Blood',
      'Serum',
      'Plasma',
      'Cord blood',
      'Dried blood spot samples',
      'Breast milk',
      'Hair',
      'Nails',
      'Placenta',
      'Meconium',
      'Saliva',
      'Semen',
      'Faeces',
      'Adipose tissue',
      'Volumetric absorptive microsamples',
    ],
    'substance_groups' => [
      'Acrylamide',
      'Aprotic solvents',
      'Aromatic amines',
      'Bisphenols',
      'Cotinine',
      'Diisocyanates',
      'DINH',
      'Dioxins',
      'Flame retardants',
      'Furans',
      'Metals and trace elements',
      'Musks',
      'Mycotoxins',
      'Parabens',
      'Pesticides',
      'Per- and polyfluoroalkyl substances (PFAS)',
      'Phthalates',
      'Polychlorinated biphenyls (PCBs)',
      'Polycyclic aromatic hydrocarbons (PAHs)',
      'UV filters-benzophenones',
    ],
  ];

  foreach ($terms as $vid => $names) {
    foreach ($names as $idx => $name) {
      $existing_term = $term_storage->loadByProperties([
        'vid' => $vid,
        'name' => $name,
      ]);
      if (!empty($existing_term)) {
        continue;
      }

      $term = Term::create([
        'vid' => $vid,
        'name' => $name,
        'weight' => $idx,
      ]);
      $term->save();
    }
  }
}

/**
 * Add default image to laboratories.
 */
function parc_core_deploy_9007() {
  $media = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties([
    'uuid' => '69f46146-cf01-42d6-b34f-29638e19b8bf',
  ]);
  $media = reset($media);
  if (empty($media)) {
    $image_path = \Drupal::service('extension.list.module')
        ->getPath('parc_core') . '/assets/default-laboratory-image.png';

    /** @var \Drupal\Core\File\FileSystemInterface $file_system */
    $file_system = \Drupal::service('file_system');
    $destination = 'public://2023-08/default-laboratory-image.png';
    $directory = 'public://2023-08';
    $file_system->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $file_system->copy($image_path, $destination, FileSystemInterface::EXISTS_REPLACE);

    $file = File::create([
      'uid' => 1,
      'filename' => 'default-laboratory-image.png',
      'uri' => $destination,
      'status' => 1,
    ]);
    $file->save();

    $media = Media::create([
      'bundle' => 'image',
      'name' => 'Placeholder laboratory image',
      'uuid' => '69f46146-cf01-42d6-b34f-29638e19b8bf',
      'field_media_image' => $file,
    ]);
    $media->save();
  }

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $results = $node_storage->getQuery()
    ->condition('type', 'laboratory')
    ->notExists('field_media_image')
    ->accessCheck(FALSE)
    ->execute();

  foreach ($results as $result) {
    $node = $node_storage->load($result);
    $node->set('field_media_image', $media);
    $node->save();
  }
}

/**
 * Create training topics.
 */
function parc_core_deploy_9008() {
  if (!Vocabulary::load('training_types')) {
    throw new Exception('Training types vocabulary not yet created');
  }

  $terms = [
    'FAIR & databases' => '#00342E',
    'Human health' => '#00564C',
    'Risk assessment' => '#008475',
    'Statistics & modelling' => '#1DA998',
    'Transferable skills' => '#2EC7B4',
    'Hazard assessment' => '#31D9C4',
    'Exposure assessment' => '#75D1C6',
    'Policy and regulation' => '#9AD3CD',
  ];

  $weight = 0;
  foreach ($terms as $name => $color) {
    $term = Term::create([
      'vid' => 'training_types',
      'name' => $name,
      'field_color' => [
        'color' => $color,
      ],
      'weight' => $weight++,
    ]);
    $term->save();
  }
}

/**
 * Migrate field_parc_training to field_organizer.
 */
function parc_core_deploy_9010() {
  $node_storage = \Drupal::entityTypeManager()
    ->getStorage('node');

  $events = $node_storage
    ->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'events')
    ->execute();

  foreach ($events as $event) {
    $event = $node_storage->load($event);
    $organizer = !empty($event->get('field_parc_training')->value)
      ? 'parc'
      : 'external';
    $event->set('field_organizer', $organizer);
    $event->save();
  }
}

/**
 * Import projects.
 */
function parc_core_deploy_9011() {
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  $topics = [
    'Provide protection against most harmful chemicals' => '#F5D475',
    'Address chemical pollution in the natural environment' => '#1C85FF',
    'Biodiversity protection' => '#F58296',
    'Shift away from animal testing' => '#31D9C4',
  ];

  $saved_topics = [];

  $weight = 0;
  foreach ($topics as $name => $color) {
    $term = $term_storage->create([
      'tid' => 1000 + $weight,
      'vid' => 'project_topics',
      'name' => $name,
      'field_color' => [
        'color' => $color,
      ],
      'weight' => $weight++,
    ]);
    $saved_topics[$name] = $term;
    $term->save();
  }

  $projects_path = \Drupal::service('extension.list.module')->getPath('parc_core') . '/data/projects.csv';
  $file = fopen($projects_path, 'r');
  $headers = fgetcsv($file);
  $data = [];
  while (($row = fgetcsv($file)) !== FALSE) {
    $rowData = array_combine($headers, $row);
    $data[] = $rowData;
  }
  fclose($file);

  $project_topics = [
    1 => ['Provide protection against most harmful chemicals'],
    2 => ['Provide protection against most harmful chemicals',  'Address chemical pollution in the natural environment'],
    3 => ['Address chemical pollution in the natural environment'],
    4 => ['Biodiversity protection'],
    5 => ['Shift away from animal testing'],
    6 => ['Shift away from animal testing', 'Biodiversity protection'],
    7 => ['Provide protection against most harmful chemicals', 'Shift away from animal testing'],
  ];

  $allowed_keywords = [
    'NGRA',
    'Environment',
    'Human health',
    'Human biomonitoring',
    'Workers',
    'Monitoring methods',
    'Risk Assessment',
    'Mixtures',
    'Health Effects',
  ];

  $month_zero = '1 April 2022';

  foreach ($data as $row) {
    $project_topic_names = $project_topics[$row['Category']];
    $topics = [];
    foreach ($project_topic_names as $project_topic_name) {
      $topics[] = $saved_topics[$project_topic_name];
    }

    $project_keywords = [];
    foreach ($allowed_keywords as $keyword_name) {
      if (empty(trim($row[$keyword_name]))) {
        continue;
      }
      $project_keyword = $term_storage->loadByProperties([
        'vid' => 'project_keywords',
        'name' => $keyword_name,
      ]);
      if (!empty($project_keyword)) {
        $project_keyword = reset($project_keyword);
      }
      else {
        $project_keyword = $term_storage->create([
          'vid' => 'project_keywords',
          'name' => $keyword_name,
          'field_color' => [
            'color' => sprintf('#%06X', mt_rand(0, 0xFFFFFF)),
          ],
        ]);
        $project_keyword->save();
      }
      $project_keywords[] = $project_keyword;
    }

    $month_start = $row['Project start (in PARC Month)'];
    $date_start = date('Y-m-d', strtotime("+$month_start months", strtotime($month_zero)));
    $month_end = $row['Project end (in PARC Month)'];
    $date_end = date('Y-m-d', strtotime("+$month_end months", strtotime($month_zero)));

    $node_data = [
      'type' => 'project',
      'title' => $row['Short Title'],
      'field_date_range' => [
        'value' => $date_start,
        'end_value' => $date_end,
      ],
      'field_project_abbreviation' => $row['Project Abbreviation'],
      'field_project_topics' => $topics,
      'field_project_keywords' => $project_keywords,
      'field_slideshow_position' => 'top',
    ];
    $node = \Drupal::entityTypeManager()->getStorage('node')->create($node_data);
    $node->save();
  }
}

/**
 * Update labs vocabularies.
 */
function parc_core_deploy_10001() {
  $terms = [
    'sampling_types' => [
      'Other matrix',
    ],
    'substance_groups' => [
      'Pesticides-glyphosate',
      'Pesticides-neonicotinoids',
      'Pesticides-organochlorines',
      'Pesticides-organophosphates',
      'Pesticides-phenylpyrazoles',
      'Pesticides-pyrethroids',
      'Pesticides-others',
      'Other chemicals',
    ],
  ];

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($terms as $vid => $names) {
    foreach ($names as $idx => $name) {
      $existing_term = $term_storage->loadByProperties([
        'vid' => $vid,
        'name' => $name,
      ]);
      if (!empty($existing_term)) {
        continue;
      }

      $term = Term::create([
        'vid' => $vid,
        'name' => $name,
        'weight' => $idx,
      ]);
      $term->save();
    }
  }

  $deleted_groups = [
    'DINH',
    'Pesticides',
  ];
  foreach ($deleted_groups as $name) {
    $existing_term = $term_storage->loadByProperties([
      'name' => $name,
      'vid' => 'substance_groups',
    ]);

    if (empty($existing_term)) {
      continue;
    }

    $existing_term = reset($existing_term);
    $existing_term->delete();
  }
}

/**
 * Import labs.
 */
function parc_core_deploy_10002() {
  $groups_map = [
    'pfas' => 'Per- and polyfluoroalkyl substances (PFAS)',
    'phthalates' => 'Phthalates',
    'metals' => 'Metals and trace elements',
    'flame_retardants' => 'Flame retardants',
    'bisphenols' => 'Bisphenols',
    'pahs' => 'Polycyclic aromatic hydrocarbons (PAHs)',
    'cotinine' => 'Cotinine',
    'pcbs' => 'Polychlorinated biphenyls (PCBs)',
    'acrylamide' => 'Acrylamide',
    'mycotoxins' => 'Mycotoxins',
    'pest_pyrethroids' => 'Pesticides-pyrethroids',
    'pest_organophos' => 'Pesticides-organophosphates',
    'pest_phenylpyr' => 'Pesticides-phenylpyrazoles',
    'pest_glyphosate' => 'Pesticides-glyphosate',
    'pest_organochlorine' => 'Pesticides-organophosphates',
    'pest_neonicotinoids' => 'Pesticides-neonicotinoids',
    'pest_others' => 'Pesticides-others',
    'aproticsolvents' => 'Aprotic solvents',
    'uvfilters_benzophenones' => 'UV filters-benzophenones',
    'diisocyanates' => 'Diisocyanates',
    'aromatic_amines' => 'Aromatic amines',
    'parabens' => 'Parabens',
    'dioxins_furans' => 'Furans',
    'other_chemicals' => 'Other chemicals',
    'musks' => 'Musks',
  ];

  $sample_map = [
    'serum' => 'Serum',
    'plasma' => 'Plasma',
    'urine' => 'Urine',
    'wholeblood' => 'Whole blood',
    'dbs' => 'Dried blood spot samples',
    'breastmilk' => 'Breast milk',
    'cordblood' => 'Cord blood',
    'placenta' => 'Placenta',
    'othermatrix' => 'Other matrix',
    'semen' => 'Semen',
    'meconium' => 'Meconium',
    'hair' => 'Hair',
    'nails' => 'Nails',
    'saliva' => 'Saliva',
    'faeces' => 'Faeces',
    'adiposetissue' => 'Adipose tissue',
    'vams' => 'Volumetric absorptive microsamples',
  ];

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $existing_labs = $node_storage->loadByProperties([
    'type' => 'laboratory',
  ]);
  foreach ($existing_labs as $existing_lab) {
    $existing_lab->delete();
  }

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $module_path = \Drupal::service('extension.list.module')->getPath('parc_core');
  $file_path = $module_path . '/data/labs.csv';

  $file = fopen($file_path, 'r');
  $headers = fgetcsv($file);
  while (FALSE !== ($line = fgetcsv($file))) {
    $row = array_combine($headers, $line);

    $country = $row['lab_country'];
    $country_term = $term_storage->loadByProperties([
      'vid' => 'countries',
      'name' => $country,
    ]);
    if (empty($country_term)) {
      continue;
    }
    $country_term = reset($country_term);

    $institute = $row['lab_inst'];
    $title = $row['lab_name'];
    $address = $row['lab_adress'];
    $city = $row['City lab'];
    $latitude = $row['Latitude'];
    $longitude = $row['Longitude'];

    $lab_type = $row['lab_type'];
    $lab_type_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $lab_type,
    ]);
    if (empty($lab_type_term)) {
      continue;
    }
    $lab_type_term = reset($lab_type_term);

    $contact_name = $row['lab_person_name'];
    $contact_email = $row['lab_person_email'];

    $matrix_entries = [];
    foreach ($headers as $column) {
      if (!str_contains($column, '.')) {
        continue;
      }

      if (empty(trim($row[$column]))) {
        continue;
      }

      [$substance_group, $sampling_type] = explode('.', $column);
      if (empty($groups_map[$substance_group])) {
        continue;
      }
      $substance_group = $groups_map[$substance_group];
      $substance_group_term = $term_storage->loadByProperties([
        'vid' => 'substance_groups',
        'name' => $substance_group,
      ]);
      if (empty($substance_group_term)) {
        continue;
      }
      $substance_group_term = reset($substance_group_term);

      if (empty($sample_map[$sampling_type])) {
        continue;
      }
      $sampling_type = $sample_map[$sampling_type];
      $sampling_type_term = $term_storage->loadByProperties([
        'vid' => 'sampling_types',
        'name' => $sampling_type,
      ]);
      if (empty($sampling_type_term)) {
        continue;
      }
      $sampling_type_term = reset($sampling_type_term);

      /** @var \Drupal\paragraphs\ParagraphInterface $matrix_entry */
      $matrix_entry = $paragraph_storage->create([
        'type' => 'lab_matrix',
        'field_sampling_type' => $sampling_type_term,
        'field_substance_group' => $substance_group_term,
      ]);
      $matrix_entry->save();
      $matrix_entries[] = [
        'target_id' => $matrix_entry->id(),
        'target_revision_id' => $matrix_entry->getRevisionId(),
      ];
    }

    $lab = $node_storage->create([
      'type' => 'laboratory',
      'title' => $title,
      'field_institute_name' => $institute,
      'field_country' => $country_term,
      'field_address_data' => $address,
      'field_city' => $city,
      'field_coordinates' => [
        'lat' => $latitude,
        'lng' => $longitude,
      ],
      'field_lab_type' => $lab_type_term,
      'field_contact_name' => $contact_name,
      'field_contact_email' => $contact_email,
      'field_substances_matrix' => $matrix_entries,
    ]);
    $lab->save();
  }
}


/**
 * Migrate lab contacts.
 */
function parc_core_deploy_10003() {
  $node_storage = \Drupal::entityTypeManager()
    ->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()
    ->getStorage('paragraph');

  $results = $node_storage
    ->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'laboratory')
    ->execute();

  foreach ($results as $result) {
    $result = $node_storage->load($result);

    // Skip nodes that already have the new field populated.
    if (!$result->get('field_lab_contacts')->isEmpty()) {
      continue;
    }

    $contact_names = $result->get('field_contact_name')->value;
    $contact_emails = $result->get('field_contact_email')->value;

    // If either field is empty, skip this node.
    if (empty($contact_names) || empty($contact_emails)) {
      continue;
    }

    // Create a new paragraph item.
    $paragraph = $paragraph_storage->create([
      'type' => 'contact',
      'field_name' => [
        'value' => $contact_names,
      ],
      'field_email' => [
        'value' => $contact_emails,
      ],
    ]);

    // Save the paragraph item.
    $paragraph->save();

    // Add the paragraph item to the node's field_contacts field.
    $result->get('field_lab_contacts')->appendItem($paragraph);

    // Save the node.
    $result->save();
  }
}

/**
 * Create training topics.
 */
function parc_core_deploy_10004() {
  $terms = [
    'Ethics framework' => '#008475',
    'Policy and regulation' => '#D87283',
    'Exposure assessment' => '#8B33AE',
    'Hazard and risk ' => '#2CC7B4',
    'FAIR data and data management ' => '#B2984F',
    'Statistics ' => '#0475F9',
    'SSbD ' => '#E45C4D',
  ];

  $weight = 0;
  foreach ($terms as $name => $color) {
    $term = Term::create([
      'vid' => 'course_domains_of_interest',
      'name' => $name,
      'field_color' => [
        'color' => $color,
      ],
      'weight' => $weight++,
    ]);
    $term->save();
  }

  $terms = [
    'Chemicals prioritization' => '#D87283',
    'Regulatory policy frameworks' => '#D87283',
    'Risk communication' => '#D87283',

    'Environmental monitoring' => '#8B33AE',
    'HBM' => '#8B33AE',
    'Innovative' => '#8B33AE',
    'Modelling' => '#8B33AE',
    'QA/QC' => '#8B33AE',

    'In vivo testing' => '#2CC7B4',
    'NAMs' => '#2CC7B4',
    'IATAs' => '#2CC7B4',
    'AOPs' => '#2CC7B4',
    'IVIVE' => '#2CC7B4',
    'Risk assessment methods/frameworks' => '#2CC7B4',

    'FAIR' => '#B2984F',
    'Databases' => '#B2984F',
  ];
  $weight = 0;
  foreach ($terms as $name => $color) {
    $term = Term::create([
      'vid' => 'course_topics',
      'name' => $name,
      'field_color' => [
        'color' => $color,
      ],
      'weight' => $weight++,
    ]);
    $term->save();
  }

  $terms = [
    'Alkaloid',
    'Anilines and MOCA',
    'Care products',
    'DINCH',
    'Glycol Ethers',
    'Advanced (nano)materials',
    'Chemicals Mixtures',
    'Natural Toxins',
    'Pesticides',
    'Volatile Anaesthetics',
    'Volatile Organic Compounds (VOCs)',
  ];
  foreach ($terms as $name) {
    $term = Term::create([
      'vid' => 'substance_groups',
      'name' => $name,
    ]);
    $term->save();
  }
}

/**
 * Import courses.
 */
function parc_core_deploy_10005() {
  $courses_path = \Drupal::service('extension.list.module')->getPath('parc_core') . '/data/courses.csv';
  $file = fopen($courses_path, 'r');
  $headers = fgetcsv($file);
  $data = [];
  while (($row = fgetcsv($file)) !== FALSE) {
    $rowData = array_combine($headers, $row);
    foreach ($rowData as &$value) {
      $value = trim($value);
    }
    $data[] = $rowData;
  }
  fclose($file);

  foreach ($data as $row) {
    $domains = [];
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    if (!empty($row['Domain'])) {
      foreach (explode(';', $row['Domain']) as $domain) {
        $domain = trim($domain);
        if (empty($domain)) {
          continue;
        }
        $term = $term_storage->loadByProperties([
          'name' => $domain,
          'vid' => 'course_domains_of_interest',
        ]);
        if (empty($term)) {
          continue;
        }

        $term = reset($term);
        $domains[] = $term;
      }
    }

    $topics = [];
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    if (!empty($row['Topic'])) {
      foreach (explode(';', $row['Topic']) as $topic) {
        $topic = trim($topic);
        if (empty($topic)) {
          continue;
        }
        $term = $term_storage->loadByProperties([
          'name' => $topic,
          'vid' => 'course_topics',
        ]);
        if (empty($term)) {
          continue;
        }

        $term = reset($term);
        $topics[] = $term;
      }
    }

    $substances = [];
    $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    if (!empty($row['Substance Group'])) {
      foreach (explode(';', $row['Substance Group']) as $substance) {
        $substance = trim($substance);
        if (empty($substance)) {
          continue;
        }
        $term = $term_storage->loadByProperties([
          'name' => $substance,
          'vid' => 'substance_groups',
        ]);
        if (empty($term)) {
          continue;
        }

        $term = reset($term);
        $substances[] = $term;
      }
    }

    $node_data = [
      'type' => 'learning_material',
      'title' => $row['Resource'],
      'field_course_accessibility' => $row['Accessibility'],
      'body' => [
        'format' => 'full_html',
        'value' => $row['Additional remarks'],
      ],
      'field_d_date' => !empty($row['Date of development/publication'])
        ? date('Y-m-d', strtotime($row['Date of development/publication']))
        : NULL,
      'field_domains_of_interest' => $domains,
      'field_external_url' => [
        'uri' => $row['URL']
      ],
      'field_expertise' => explode(';', $row['Level of expertise']),
      'field_owner' => $row['Owner'],
      'field_reading_time' => $row['Reading time'],
      'field_course_topics' => $topics,
      'field_course_stakeholder' => explode(';', $row['Stakeholder']),
      'field_substance_group' => $substances,
      'field_course_type' => $row['Type of education/training material'],
    ];
    $node = \Drupal::entityTypeManager()->getStorage('node')->create($node_data);
    $node->save();
  }
}

/**
 * Create SSBD menu entries.
 */
function parc_core_deploy_10006() {
  $entries = [
    [
      'title' => 'Introduction to SSbD',
      'url' => '/ssbd',
      'class' => 'ssbd-menu-introduction-to-ssbd',
    ],
    [
      'title' => 'EU legislation & link to the SSbD',
      'url' => '/ssbd/eu-legislation-link-to-the-ssbd',
      'class' => 'ssbd-menu-eu-legislation-link-to-the-ssbd',
    ],
    [
      'title' => 'Test guidelines and standards',
      'url' => '/ssbd/test-guidelines-and-standards',
      'class' => 'ssbd-menu-test-guidelines-and-standards',
    ],
    [
      'title' => 'Tools & methods',
      'url' => '/ssbd/tools-methods',
      'class' => 'ssbd-menu-tools-methods',
    ],
    [
      'title' => 'Data & databases',
      'url' => '/ssbd/data-databases',
      'class' => 'ssbd-menu-data-databases',
    ],
    [
      'title' => 'Education & training',
      'url' => '/ssbd/education-training',
      'class' => 'ssbd-menu-education-training',
    ],
    [
      'title' => 'Case studies & practical application',
      'url' => '/ssbd/case-studies-practical-application',
      'class' => 'ssbd-menu-case-studies-practical-application',
    ],
    [
      'title' => 'User community',
      'url' => '/ssbd/user-community',
      'class' => 'ssbd-menu-user-community',
    ],
    [
      'title' => 'Announcements',
      'url' => '/ssbd/announcements',
      'class' => 'ssbd-menu-announcements',
    ],
    [
      'title' => 'FAQs',
      'url' => '/ssbd/faqs',
      'class' => 'ssbd-menu-faqs',
    ],
  ];

  $menu_name = 'ssbd-repository';

  foreach ($entries as $idx => $entry) {
    // Check if the menu link already exists.
    $existing_links = \Drupal::entityTypeManager()
      ->getStorage('menu_link_content')
      ->loadByProperties(['title' => $entry['title'], 'menu_name' => $menu_name]);
    if ($existing_links) {
      $existing_link = reset($existing_links);
      $existing_link->delete();
    }

    // Create a new menu link entity.
    $menu_link = MenuLinkContent::create([
      'title' => $entry['title'],
      'link' => [
        'uri' => 'internal:' . $entry['url'],
        'options' => ['attributes' => ['class' => [$entry['class']]]],
      ],
      'menu_name' => $menu_name,
      'expanded' => TRUE,
      'weight' => $idx,
    ]);

    $menu_link->save();
  }
}

/**
 * Import labs.
 */
function parc_core_deploy_import_labs() {
  $groups_map = [
    'pfas' => 'Per- and polyfluoroalkyl substances (PFAS)',
    'phthalates' => 'Phthalates',
    'metals' => 'Metals and trace elements',
    'flame_retardants' => 'Flame retardants',
    'bisphenols' => 'Bisphenols',
    'pahs' => 'Polycyclic aromatic hydrocarbons (PAHs)',
    'cotinine' => 'Cotinine',
    'pcbs' => 'Polychlorinated biphenyls (PCBs)',
    'acrylamide' => 'Acrylamide',
    'mycotoxins' => 'Mycotoxins',
    'pest_pyrethroids' => 'Pesticides-pyrethroids',
    'pest_organophos' => 'Pesticides-organophosphates',
    'pest_phenylpyr' => 'Pesticides-phenylpyrazoles',
    'pest_glyphosate' => 'Pesticides-glyphosate',
    'pest_organochlorine' => 'Pesticides-organophosphates',
    'pest_neonicotinoids' => 'Pesticides-neonicotinoids',
    'pest_others' => 'Pesticides-others',
    'aproticsolvents' => 'Aprotic solvents',
    'uvfilters_benzophenones' => 'UV filters-benzophenones',
    'diisocyanates' => 'Diisocyanates',
    'aromatic_amines' => 'Aromatic amines',
    'parabens' => 'Parabens',
    'dioxins_furans' => 'Furans',
    'other_chemicals' => 'Other chemicals',
    'musks' => 'Musks',
  ];

  $sample_map = [
    'serum' => 'Serum',
    'plasma' => 'Plasma',
    'urine' => 'Urine',
    'wholeblood' => 'Whole blood',
    'dbs' => 'Dried blood spot samples',
    'breastmilk' => 'Breast milk',
    'cordblood' => 'Cord blood',
    'placenta' => 'Placenta',
    'othermatrix' => 'Other matrix',
    'semen' => 'Semen',
    'meconium' => 'Meconium',
    'hair' => 'Hair',
    'nails' => 'Nails',
    'saliva' => 'Saliva',
    'faeces' => 'Faeces',
    'adiposetissue' => 'Adipose tissue',
    'vams' => 'Volumetric absorptive microsamples',
  ];

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $existing_labs = $node_storage->loadByProperties([
    'type' => 'laboratory',
  ]);
  foreach ($existing_labs as $existing_lab) {
    $existing_lab->delete();
  }

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $module_path = \Drupal::service('extension.list.module')->getPath('parc_core');
  $file_path = $module_path . '/data/labs.csv';

  $file = fopen($file_path, 'r');
  $headers = fgetcsv($file);

  $lats = [];

  while (FALSE !== ($line = fgetcsv($file))) {
    $row = array_combine($headers, $line);

    $country = $row['lab_country'];
    $country_term = $term_storage->loadByProperties([
      'vid' => 'countries',
      'name' => $country,
    ]);
    if (empty($country_term)) {
      continue;
    }
    $country_term = reset($country_term);

    $institute = $row['lab_inst'];
    $title = $row['lab_nm'];
    $address = $row['lab_adress'];
    $city = $row['lab_city'];
    $latitude = $row['Latitude'];
    if (in_array($latitude, $lats)) {
      $latitude += 0.0006;
    }
    $lats[] = $latitude;

    $longitude = $row['Longitude'];
    $external_id = $row['pid'];

    $lab_type = $row['lab_type'];
    $lab_type_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $lab_type,
    ]);
    if (empty($lab_type_term)) {
      continue;
    }
    $lab_type_term = reset($lab_type_term);

    $contact_name = $row['lab_person_name'];
    $contact_email = $row['lab_person_email'];

    $matrix_entries = [];
    foreach ($headers as $column) {
      if (!str_contains($column, '.')) {
        continue;
      }

      if (empty(trim($row[$column]))) {
        continue;
      }

      [$substance_group, $sampling_type] = explode('.', $column);
      if (empty($groups_map[$substance_group])) {
        continue;
      }
      $substance_group = $groups_map[$substance_group];
      $substance_group_term = $term_storage->loadByProperties([
        'vid' => 'substance_groups',
        'name' => $substance_group,
      ]);
      if (empty($substance_group_term)) {
        continue;
      }
      $substance_group_term = reset($substance_group_term);

      if (empty($sample_map[$sampling_type])) {
        continue;
      }
      $sampling_type = $sample_map[$sampling_type];
      $sampling_type_term = $term_storage->loadByProperties([
        'vid' => 'sampling_types',
        'name' => $sampling_type,
      ]);
      if (empty($sampling_type_term)) {
        continue;
      }
      $sampling_type_term = reset($sampling_type_term);

      /** @var \Drupal\paragraphs\ParagraphInterface $matrix_entry */
      $matrix_entry = $paragraph_storage->create([
        'type' => 'lab_matrix',
        'field_sampling_type' => $sampling_type_term,
        'field_substance_group' => $substance_group_term,
      ]);
      $matrix_entry->save();
      $matrix_entries[] = [
        'target_id' => $matrix_entry->id(),
        'target_revision_id' => $matrix_entry->getRevisionId(),
      ];
    }

    $lab = $node_storage->create([
      'type' => 'laboratory',
      'title' => $title,
      'field_institute_name' => $institute,
      'field_country' => $country_term,
      'field_address_data' => $address,
      'field_city' => $city,
      'field_coordinates' => [
        'lat' => $latitude,
        'lng' => $longitude,
      ],
      'field_lab_type' => $lab_type_term,
      'field_contact_name' => $contact_name,
      'field_contact_email' => $contact_email,
      'field_substances_matrix' => $matrix_entries,
      'field_external_id' => $external_id,
      'field_lab_category' => 'hbm',
    ]);
    $lab->save();
  }
}

/**
 * Set lab category for existing labs.
 */
function parc_core_deploy_update_hbm_labs() {
  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $existing_labs = $node_storage->loadByProperties([
    'type' => 'laboratory',
  ]);
  foreach ($existing_labs as $existing_lab) {
    $existing_lab->set('field_lab_category', 'hbm');
    $existing_lab->save();
  }
}

/**
 * Import air labs.
 */
function parc_core_deploy_update_hbm_labs_import() {
  $groups_map = [
    'pfas' => 'Per- and polyfluoroalkyl substances (PFAS)',
    'phthalates' => 'Phthalates',
    'metals' => 'Metals and trace elements',
    'flame_retardants' => 'Flame retardants',
    'bisphenols' => 'Bisphenols',
    'pahs' => 'Polycyclic aromatic hydrocarbons (PAHs)',
    'cotinine' => 'Cotinine',
    'pcbs' => 'Polychlorinated biphenyls (PCBs)',
    'acrylamide' => 'Acrylamide',
    'mycotoxins' => 'Mycotoxins',
    'pest_pyrethroids' => 'Pesticides-pyrethroids',
    'pest_organophos' => 'Pesticides-organophosphates',
    'pest_phenylpyr' => 'Pesticides-phenylpyrazoles',
    'pest_glyphosate' => 'Pesticides-glyphosate',
    'pest_organochlorines' => 'Pesticides-organochlorines',
    'pest_neonicotinoids' => 'Pesticides-neonicotinoids',
    'pest_others' => 'Pesticides-others',
    'aproticsolvents' => 'Aprotic solvents',
    'uvfilters_benzophenones' => 'UV filters-benzophenones',
    'diisocyanates' => 'Diisocyanates',
    'aromatic_amines' => 'Aromatic amines',
    'parabens' => 'Parabens',
    'dioxins_furans' => 'Furans',
    'other_chemicals' => 'Other chemicals',
    'musks' => 'Musks',
  ];

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($groups_map as $id => $name) {
    $term = $term_storage->loadByProperties([
      'name' => $name,
      'vid' => 'substance_groups',
    ]);

    if (empty($term)) {
      continue;
    }

    /** @var \Drupal\taxonomy\TermInterface $term */
    $term = reset($term);
    $term->set('machine_name', $id);
    $term->save();
  }

  $sample_map = [
    'serum' => 'Serum',
    'plasma' => 'Plasma',
    'urine' => 'Urine',
    'wholeblood' => 'Whole blood',
    'dbs' => 'Dried blood spot samples',
    'breastmilk' => 'Breast milk',
    'cordblood' => 'Cord blood',
    'placenta' => 'Placenta',
    'othermatrix' => 'Other matrix',
    'semen' => 'Semen',
    'meconium' => 'Meconium',
    'hair' => 'Hair',
    'nails' => 'Nails',
    'saliva' => 'Saliva',
    'faeces' => 'Faeces',
    'adiposetissue' => 'Adipose tissue',
    'vams' => 'Volumetric absorptive microsamples',
  ];
  foreach ($sample_map as $id => $name) {
    $term = $term_storage->loadByProperties([
      'name' => $name,
      'vid' => 'sampling_types',
    ]);

    if (empty($term)) {
      continue;
    }

    /** @var \Drupal\taxonomy\TermInterface $term */
    $term = reset($term);
    $term->set('machine_name', $id);
    $term->save();
  }

  $terms = [
    'sampling_types' => [
      'gas' => 'Gas phase',
      'part' => 'Particle phase',
    ],
    'substance_groups' => [
      'nh3' => 'Ammonia',
      'c6h6' => 'Benzene',
      'co2' => 'Carbon dioxide ',
      'co' => 'Carbon monoxide ',
      'no' => 'Nitrogen oxide',
      'no2' => 'Nitrogen dioxide ',
      'o3' => 'Ozone ',
      'so2' => 'Sulfur dioxide ',
      'asb' => 'Asbestos',
      'benzoth' => 'Benzothiazoles',
      'bc' => 'Black carbon',
      'chlorpar' => 'Chlorinated paraffins',
      'dechlor' => 'Dechloranes',
      'disbyprod' => 'Disinfection by-products',
      'dioxfur' => 'Dioxins and furans',
      'form' => 'Formaldehyde',
      'halan' => 'Halogenated anaesthetics',
      'lys' => 'Lysmeral',
      'mdi_tdi' => 'MDI/TDI',
      'hg' => 'Mercury',
      'nitrosam' => 'Nitrosamines',
      'odour' => 'Odour',
      'oilmist' => 'Oil mist',
      'ocec' => 'Organic and elemental carbon',
      'opes' => 'Organophosphate ester plasticizers (OPEs)',
      'phenols' => 'Phenols',
      'plasticmon' => 'Plastic monomers',
      'rn' => 'Radon',
      'si' => 'Silicon',
      'siloxanes' => 'Siloxanes',
      'sugars_tetrols' => 'Sugars, sugar alcohols, tetrols',
      'vocs' => 'Volatile and semi-volatile organic compounds (VOCs and SVOCs)',
      'volflcl' => 'Volatile fluorinated and chlorinated substances ',
      'wsi' => 'Water soluble ions ',
      'pm10' => 'Particles (PM10)',
      'pm25' => 'Particles (PM2.5)',
      'part_total' => 'Particles (total)',
      'ufp' => 'Ultrafine particles',
      'as10' => 'Arsenic (As) in PM10',
      'as25' => 'Arsenic (As) in PM2.5',
      'benzoapyrene10' => 'Benzo(a)pyrene in PM10',
      'cd10' => 'Cadmium (Cd) in PM10',
      'cd25' => 'Cadmium (Cd) in PM2.5',
      'ni10' => 'Nickel (Ni) in PM10',
      'ni25' => 'Nickel (Ni) in PM2.5',
      'pb10' => 'Lead (Pb) in PM10',
      'pb25' => 'Lead (Pb) in PM2.5',
    ],
  ];

  foreach ($terms as $vid => $term_lists) {
    foreach ($term_lists as $machine_name => $name) {
      $existing_term = $term_storage->loadByProperties([
        'vid' => $vid,
        'machine_name' => $machine_name,
      ]);
      if (!empty($existing_term)) {
        continue;
      }

      $term = $term_storage->create([
        'vid' => $vid,
        'name' => $name,
        'machine_name' => $machine_name,
      ]);
      $term->save();
    }
  }

  $map = [
    'acryl' => 'acrylamide',
    'aprsolv' => 'aproticsolvents',
    'aram' => 'aromatic_amines',
    'bis' => 'bisphenols',
    'cot' => 'cotinine',
    'diisocy' => 'diisocyanates',
    'flameret' => 'flame_retardants',
    'metals' => 'metals',
    'musks' => 'musks',
    'mycotox' => 'mycotoxins',
    'parab' => 'parabens',
    'pfas' => 'pfas',
    'pest_glyph' => 'pest_glyphosate',
    'pest_neonicot' => 'pest_neonicotinoids',
    'pest_orgchlor' => 'pest_organochlorines',
    'pest_orgphos' => 'pest_organophos',
    'pest_phenylpyr' => 'pest_phenylpyr',
    'pest_pyreth' => 'pest_pyrethroids',
    'phthalates' => 'phthalates',
    'pcbs' => 'pcbs',
    'pahs' => 'pahs',
    'uvfilters_benzoph' => 'uvfilters_benzophenones',
    'other_chem' => 'other_chemicals',
  ];

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $module_path = \Drupal::service('extension.list.module')->getPath('parc_core');
  $file_path = $module_path . '/data/air_labs.csv';

  $file = fopen($file_path, 'r');
  $headers = fgetcsv($file);

  $lats = [];

  $existing_nodes = $node_storage->loadByProperties([
    'type' => 'laboratory',
    'field_lab_category' => 'air',
  ]);
  foreach ($existing_nodes as $node) {
    $node->delete();
  }

  while (FALSE !== ($line = fgetcsv($file))) {
    $row = array_combine($headers, $line);

    $country = $row['lab_country'];
    $country_term = $term_storage->loadByProperties([
      'vid' => 'countries',
      'name' => $country,
    ]);
    if (empty($country_term)) {
      continue;
    }
    $country_term = reset($country_term);

    $institute = $row['lab_inst'];
    $title = $row['lab_nm'] ?? $row['lab_name'];
    $address = $row['lab_adress'] ?? $row['lab_address'];
    $city = $row['lab_city'];
    $latitude = $row['Latitude'] ?? $row['latitude'];
    if (in_array($latitude, $lats)) {
      $latitude += 0.0006;
    }
    $lats[] = $latitude;

    $longitude = $row['Longitude'] ?? $row['longitude'];
    $external_id = $row['pid'] ?? $row['id'];

    $lab_type = $row['lab_type'];
    $lab_type_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $lab_type,
    ]);
    if (empty($lab_type_term)) {
      continue;
    }
    $lab_type_term = reset($lab_type_term);

    $contact_name = $row['lab_person_name'];
    $contact_email = $row['lab_person_email'];

    $matrix_entries = [];
    foreach ($headers as $column) {
      if (!str_contains($column, '__')) {
        continue;
      }

      if (empty(trim($row[$column]))) {
        continue;
      }

      [$sampling_type, $substance_group] = explode('__', $column);
      if (str_contains($sampling_type, 'out_')) {
        $air_environment = 'out';
        $sampling_type = str_replace('out_', '', $sampling_type);
      }
      else {
        $sampling_type = str_replace('in_', '', $sampling_type);
        $air_environment = 'in';
      }

      $substance_group = trim($substance_group);
      $substance_group = $map[$substance_group] ?? $substance_group;
      $substance_group_term = $term_storage->loadByProperties([
        'vid' => 'substance_groups',
        'machine_name' => $substance_group,
      ]);
      if (empty($substance_group_term)) {
        continue;
      }
      $substance_group_term = reset($substance_group_term);

      $sampling_type = trim($sampling_type);
      $sampling_type_term = $term_storage->loadByProperties([
        'vid' => 'sampling_types',
        'machine_name' => $sampling_type,
      ]);
      if (empty($sampling_type_term)) {
        continue;
      }
      $sampling_type_term = reset($sampling_type_term);

      /** @var \Drupal\paragraphs\ParagraphInterface $matrix_entry */
      $matrix_entry = $paragraph_storage->create([
        'type' => 'lab_matrix',
        'field_sampling_type' => $sampling_type_term,
        'field_substance_group' => $substance_group_term,
        'field_air_environment' => $air_environment,
      ]);
      $matrix_entry->save();
      $matrix_entries[] = [
        'target_id' => $matrix_entry->id(),
        'target_revision_id' => $matrix_entry->getRevisionId(),
      ];
    }

    $lab = $node_storage->create([
      'type' => 'laboratory',
      'title' => $title,
      'field_institute_name' => $institute,
      'field_country' => $country_term,
      'field_address_data' => $address,
      'field_city' => $city,
      'field_coordinates' => [
        'lat' => $latitude,
        'lng' => $longitude,
      ],
      'field_lab_type' => $lab_type_term,
      'field_contact_name' => $contact_name,
      'field_contact_email' => $contact_email,
      'field_substances_matrix' => $matrix_entries,
      'field_external_id' => $external_id,
      'field_lab_category' => 'air',
    ]);
    $lab->save();
  }
}

/**
 * Migrate lab contacts.
 */
function parc_core_deploy_update_hbm_labs_import_2() {
  $node_storage = \Drupal::entityTypeManager()
    ->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()
    ->getStorage('paragraph');

  $results = $node_storage
    ->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'laboratory')
    ->execute();

  foreach ($results as $result) {
    $result = $node_storage->load($result);

    // Skip nodes that already have the new field populated.
    if (!$result->get('field_lab_contacts')->isEmpty()) {
      continue;
    }

    $contact_names = $result->get('field_contact_name')->value;
    $contact_emails = $result->get('field_contact_email')->value;

    // If either field is empty, skip this node.
    if (empty($contact_names) || empty($contact_emails)) {
      continue;
    }

    $contact_names = explode(';', $contact_names);
    $contact_emails = explode(';', $contact_emails);

    for ($i = 0; $i < count($contact_names); $i++) {
      // Create a new paragraph item.
      $paragraph = $paragraph_storage->create([
        'type' => 'contact',
        'field_name' => [
          'value' => trim($contact_names[$i]),
        ],
        'field_email' => [
          'value' => trim($contact_emails[$i]),
        ],
      ]);

      // Save the paragraph item.
      $paragraph->save();

      // Add the paragraph item to the node's field_contacts field.
      $result->get('field_lab_contacts')->appendItem($paragraph);
    }

    // Save the node.
    $result->save();
  }
}

/**
 * Migrate values from field_ects to field_ects_decimal.
 */
function parc_core_deploy_migrate_field_ects_to_decimal() {
  $storage = \Drupal::entityTypeManager()->getStorage('node');

  $nids = \Drupal::entityQuery('node')
    ->accessCheck(FALSE)
    ->condition('type', 'events')
    ->execute();

  foreach ($nids as $nid) {
    $revisions = $storage->revisionIds($storage->load($nid));
    foreach ($revisions as $vid) {
      $revision = $storage->loadRevision($vid);

      if ($revision->hasField('field_ects') && $revision->hasField('field_ects_decimal') && !$revision->get('field_ects')->isEmpty()) {
        $revision->set('field_ects_decimal', (float) $revision->get('field_ects')->value);
        $revision->setNewRevision(FALSE);
        $revision->isDefaultRevision(FALSE);
        $revision->save();
      }
    }

    $node = $storage->load($nid);
    if ($node->hasField('field_ects') && $node->hasField('field_ects_decimal') && !$node->get('field_ects')->isEmpty()) {
      $node->set('field_ects_decimal', (float) $node->get('field_ects')->value);
      $node->setNewRevision(TRUE);
      $node->isDefaultRevision(TRUE);
      $node->save();
    }
  }
}

/**
 * Create terms in chemicals_exposure_sources vocabulary.
 */
function parc_core_deploy_10007() {
  $terms = [
    'House dust' => ['inhalation', 'ingestion'],
    'Occupational exposure' => ['inhalation', 'dermal_absorption', 'ingestion'],
    'Personal care products' => ['dermal_absorption'],
    'Home care products' => ['inhalation', 'dermal_absorption'],
    'Breast milk' => ['ingestion'],
    'Contaminated drinking water' => ['ingestion'],
    'Contaminated products' => ['dermal_absorption', 'ingestion'],
    'Consumer food products' => ['ingestion'],
    'Contaminated air and dust' => ['inhalation'],
    'Contaminated food' => ['ingestion'],
    'Certain skin-lightening cosmetic products (long-term use)' => ['dermal_absorption'],
    'Transplacental ingestion or exposure via breastfeeding' => ['ingestion'],
    'Food' => ['ingestion'],
    'Textiles' => ['dermal_absorption'],
    'Safety equipment' => ['dermal_absorption', 'inhalation'],
    'Fabrics' => ['dermal_absorption'],
    'Plastic tableware' => ['ingestion'],
    'Tobacco smoke' => ['inhalation'],
    'Pet handling' => ['dermal_absorption', 'ingestion'],
    'Cans' => ['ingestion'],
    'Medical products used to combat head lice and scabies' => ['dermal_absorption'],
    'Prenatal ingestion' => ['ingestion'],
    'Medical devices' => ['dermal_absorption'],
    'Toys' => ['ingestion', 'dermal_absorption'],
    'Fumes from copper or lead smelting plants and their residues' => ['inhalation'],
    'Dental amalgam fillings or damaged items containing mercury' => ['inhalation', 'ingestion'],
    'Residues in former agricultural lands treated with arsenic-based pesticides' => ['ingestion', 'inhalation', 'dermal_absorption'],
    'Contaminated soil' => ['ingestion', 'dermal_absorption'],
    'Residual air concentrations at home' => ['inhalation'],
    'Contaminated surfaces' => ['dermal_absorption', 'ingestion'],
  ];

  $vid = 'chemicals_exposure_sources';
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  foreach ($terms as $name => $routes) {
    $existing = $term_storage->loadByProperties([
      'vid' => $vid,
      'name' => $name,
    ]);

    if (!empty($existing)) {
      $term = reset($existing);
    }
    else {
      $term = Term::create([
        'vid' => $vid,
        'name' => $name,
      ]);
    }

    $term->set('field_exposure_route', $routes);
    $term->save();
  }
}

/**
 * Create terms in chemicals_health_effects vocabulary.
 */
function parc_core_deploy_health_effects() {
  $terms = [
    'Cancer' => [
      'color' => '#34B4A5',
      'id' => 'D9',
    ],
    'Liver and kidney toxicity' => [
      'color' => '#31D9C4',
      'id' => 'D8',
    ],
    'Immune system effects' => [
      'color' => '#00564C',
      'id' => 'D7',
    ],
    'Reproductive and developmental effects' => [
      'color' => '#58928B',
      'id' => 'D6',
    ],
    'Endocrine distruption' => [
      'color' => '#008475',
      'id' => 'D5',
    ],
    'Skin effects' => [
      'color' => '#D9D9D9',
      'id' => 'D4',
    ],
    'Metabolic disorders' => [
      'color' => '#069A89',
      'id' => 'D1',
    ],
    'Respiratory diseases' => [
      'color' => '#01AA88',
      'id' => 'D3',
    ],
    'Neurological and neuro-developmental effects' => [
      'color' => '#A8EEE6',
      'id' => 'D2',
    ],
  ];

  $vid = 'chemicals_health_effects';
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  foreach ($terms as $name => $data) {
    $existing = $term_storage->loadByProperties([
      'vid' => $vid,
      'name' => $name,
    ]);

    if (!empty($existing)) {
      $term = reset($existing);
    }
    else {
      $term = Term::create([
        'vid' => $vid,
        'name' => $name,
      ]);
    }

    $term->set('field_color', ['color' => $data['color']]);
    $term->set('field_internal_id', $data['id']);
    $term->save();
  }
}

/**
 * Migrate survey questions to multiple questions layout.
 */
function parc_core_deploy_survey_multiple_questions() {
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');
  $vote_storage = \Drupal::entityTypeManager()->getStorage('vote');

  // Load all paragraphs of type 'survey'
  $survey_paragraphs = $paragraph_storage->loadByProperties(['type' => 'survey']);

  foreach ($survey_paragraphs as $survey) {
    if (!$survey->hasField('field_question') || $survey->get('field_question')->isEmpty()) {
      continue;
    }

    $question_text = $survey->get('field_question')->value;
    $options = $survey->get('field_options')->getValue();

    // Create new survey_question paragraph
    $survey_question = $paragraph_storage->create([
      'type' => 'survey_question',
      'field_question' => $question_text,
      'field_options' => $options,
    ]);
    $survey_question->save();

    // Attach to the survey's field_questions
    $survey->set('field_questions', [
      [
        'target_id' => $survey_question->id(),
        'target_revision_id' => $survey_question->getRevisionId(),
      ]
    ]);

    // Migrate votes for the parent entity of this survey
    $parent = $survey->getParentEntity();
    if ($parent) {
      $votes = $vote_storage->loadByProperties([
        'entity_type' => $parent->getEntityTypeId(),
        'entity_id' => $parent->id(),
        'type' => 'vote',
      ]);
      foreach ($votes as $vote) {
        $vote->set('entity_type', 'paragraph');
        $vote->set('entity_id', $survey_question->id());
        $vote->save();
      }
    }

    $survey->save();
  }
}

/**
 * Import labs.
 */
function parc_core_deploy_water_matrix() {
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  $terms = [
    'substance_groups' => [
      'alkylph' => 'Alkylphenols',
      'pestorganoph' => 'Pesticides-organophosphorus',
      'pestazol' => 'Pesticides-azoles',
      'tribut' => 'Tributyltin compounds',
      'pharm' => 'Pharmaceuticals',
      'tirerubbadd' => 'Tire rubber additives',
    ],
    'sampling_types' => [
      'surfacewater' => 'Surface water',
      'groundwater' => 'Ground water',
      'drinkingtapwater' => 'Drinking/Tap water',
      'mineralspringwater' => 'Mineral/Spring water',
      'leachate' => 'Leachate',
      'untreatedsewage' => 'Untreated sewage/inlet',
      'treatedsewage' => 'Treated sewage/outlet',
      'industrialeffluentoutlet'=> 'Industrial effluent outlet',
      'salinemarinewater' => 'Saline/Marine water',
      'regeneratedwater' => 'Regenerated water',
      'processwater' => 'Process water',
      'recreationalwater' => 'Recreational water',
      'healthcarewater' => 'Healthcare water',
      'otherwatermatrices' => 'Other water',
    ],
  ];

  foreach ($terms as $vid => $term_lists) {
    foreach ($term_lists as $machine_name => $name) {
      $existing_term = $term_storage->loadByProperties([
        'vid' => $vid,
        'machine_name' => $machine_name,
      ]);
      if (!empty($existing_term)) {
        continue;
      }

      $term = $term_storage->create([
        'vid' => $vid,
        'name' => $name,
        'machine_name' => $machine_name,
      ]);
      $term->save();
    }
  }

  $map = [
    'phtal' => 'phthalates',
    'metal' => 'metals',
    'flamret' => 'flame_retardants',
    'bisph' => 'bisphenols',
    'pestpyreth' => 'pest_pyrethroids',
    'pestorganochl' => 'pest_organochlorines',
    'pestglyph' => 'pest_glyphosate',
    'pestneonicot' => 'pest_neonicotinoids',
    'pestothers' => 'pest_others',
    'vocs' => 'volatile_organic_compounds_vocs',
    'otherchem' => 'other_chemicals',
  ];

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $module_path = \Drupal::service('extension.list.module')->getPath('parc_core');
  $file_path = $module_path . '/data/water_labs.csv';

  $file = fopen($file_path, 'r');
  $headers = fgetcsv($file);

  $lats = [];

  $existing_nodes = $node_storage->loadByProperties([
    'type' => 'laboratory',
    'field_lab_category' => 'water',
  ]);
  foreach ($existing_nodes as $node) {
    $node->delete();
  }

  while (FALSE !== ($line = fgetcsv($file))) {
    $row = array_combine($headers, $line);

    $country = $row['country'];
    $country_term = $term_storage->loadByProperties([
      'vid' => 'countries',
      'name' => $country,
    ]);
    if (empty($country_term)) {
      continue;
    }
    $country_term = reset($country_term);

    $institute = $row['inst_name'];
    $title = $row['lab_name'];
    $address = $row['lab_address'];
    $city = $row['lab_city'];
    $latitude = $row['latitude'];
    if (in_array($latitude, $lats)) {
      $latitude += 0.0006;
    }
    $lats[] = $latitude;

    $longitude = $row['longitude'];
    $external_id = $row['pid'];

    $lab_type = $row['member_parc'] == 'Yes' ? 'PARC member' : 'External laboratory';
    $lab_type_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $lab_type,
    ]);
    if (empty($lab_type_term)) {
      continue;
    }
    $lab_type_term = reset($lab_type_term);

    $contact_name = $row['contactperson_name'];
    $contact_email = $row['contactperson_email'];

    $matrix_entries = [];
    foreach ($headers as $column) {
      if (!str_contains($column, '__') && !str_contains($column, '.')) {
        continue;
      }

      if (empty(trim($row[$column]))) {
        continue;
      }

      [$substance_group, $sampling_type] = preg_split('/__|\./', $column);

      $substance_group = trim($substance_group);
      $substance_group = $map[$substance_group] ?? $substance_group;
      $substance_group_term = $term_storage->loadByProperties([
        'vid' => 'substance_groups',
        'machine_name' => $substance_group,
      ]);
      if (empty($substance_group_term)) {
        continue;
      }
      $substance_group_term = reset($substance_group_term);

      $sampling_type = trim($sampling_type);
      $sampling_type_term = $term_storage->loadByProperties([
        'vid' => 'sampling_types',
        'machine_name' => $sampling_type,
      ]);
      if (empty($sampling_type_term)) {
        continue;
      }
      $sampling_type_term = reset($sampling_type_term);

      /** @var \Drupal\paragraphs\ParagraphInterface $matrix_entry */
      $matrix_entry = $paragraph_storage->create([
        'type' => 'lab_matrix',
        'field_sampling_type' => $sampling_type_term,
        'field_substance_group' => $substance_group_term,
      ]);
      $matrix_entry->save();
      $matrix_entries[] = [
        'target_id' => $matrix_entry->id(),
        'target_revision_id' => $matrix_entry->getRevisionId(),
      ];
    }

    $lab = $node_storage->create([
      'type' => 'laboratory',
      'title' => $title,
      'field_institute_name' => $institute,
      'field_country' => $country_term,
      'field_address_data' => $address,
      'field_city' => $city,
      'field_coordinates' => [
        'lat' => $latitude,
        'lng' => $longitude,
      ],
      'field_lab_type' => $lab_type_term,
      'field_contact_name' => $contact_name,
      'field_contact_email' => $contact_email,
      'field_substances_matrix' => $matrix_entries,
      'field_external_id' => $external_id,
      'field_lab_category' => 'water',
    ]);
    $lab->save();
  }
}

/**
 * Import labs.
 */
function parc_core_deploy_eco_matrix() {
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  $terms = [
    'substance_groups' => [
      'biocides' => 'Biocides',
      'daily_use_of_products' => 'Chemicals from daily use products and materials',
      'food_packaging' => 'Chemicals from food packaging',
      'legacy' => 'Legacy organic contaminants',
    ],
    'sampling_types' => [
      'biological_matrices' => 'Biological',
      'complex_chem_products' => 'Complex chemical products',
      'complex_daily_use_products' => 'Complex daily use products and materials',
      'medicinal_products' => 'Complex medicinal products',
      'micronano_plastics' => 'Microplastics/Nanoplastics',
      'mixtures' => 'Complex environmental mixtures, toxicity drivers',
      'nanomaterials' => 'Nanomaterials',
    ],
    'lab_approaches' => [
      'biomarkers' => 'Biomarkers of effects, susceptibility',
      'chemico' => 'In chemico',
      'conceptual' => 'Conceptual, synthetic research',
      'effect' => 'Effect assessment in observational studies',
      'exvivo' => 'Ex vivo',
      'integrative' => 'Integrative approaches',
      'intervention' => 'Intervention studies of biological effects',
      'multispec' => 'Multi-species studies',
      'omics' => 'Omics',
      'silico' => 'In silico',
      'system' => 'Systems toxicology',
      'vitro' => 'In vitro',
      'vivo' => 'In vivo',
    ],
    'lab_domains' => [
      'hh' => 'Human health',
      'env' => 'Environmental effects',
      'wild' => 'Veterinary toxicology',
      'agri' => 'Agricultural plants',
      'vet' => 'Wildlife toxicology',
    ],
  ];

  foreach ($terms as $vid => $term_lists) {
    foreach ($term_lists as $machine_name => $name) {
      $existing_term = $term_storage->loadByProperties([
        'vid' => $vid,
        'machine_name' => $machine_name,
      ]);
      if (!empty($existing_term)) {
        continue;
      }

      $term = $term_storage->create([
        'vid' => $vid,
        'name' => $name,
        'machine_name' => $machine_name,
      ]);
      $term->save();
    }
  }

  $map = [
    'natural' => 'natural_toxins',
    'pharmaceuticals' => 'pharm',
    'other_matrices' => 'othermatrix',
  ];

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $module_path = \Drupal::service('extension.list.module')->getPath('parc_core');
  $file_path = $module_path . '/data/eco_labs.csv';

  $file = fopen($file_path, 'r');
  $headers = fgetcsv($file);

  $lats = [];

  $existing_nodes = $node_storage->loadByProperties([
    'type' => 'laboratory',
    'field_lab_category' => 'ecotox',
  ]);
  foreach ($existing_nodes as $node) {
    $node->delete();
  }

  while (FALSE !== ($line = fgetcsv($file))) {
    $row = array_combine($headers, $line);

    $country = $row['laboratory_country'];
    $country_term = $term_storage->loadByProperties([
      'vid' => 'countries',
      'name' => $country,
    ]);
    $country_term = reset($country_term);

    $institute = $row['department_division_laboratory'];
    $title = $row['institution_full_name'] ?: $row['department_division_laboratory'];
    $address = $row['lab_address'];
    $city = $row['lab_city'];
    $latitude = $row['Latitude'];
    if (in_array($latitude, $lats)) {
      $latitude += 0.0006;
    }
    $lats[] = $latitude;

    $longitude = $row['Longitude'];
    $external_id = $row['id_form'];

    $lab_type = $row['parc_member'] == 'yes' ? 'PARC member' : 'External laboratory';
    $lab_type_term = $term_storage->loadByProperties([
      'vid' => 'lab_types',
      'name' => $lab_type,
    ]);
    if (empty($lab_type_term)) {
      continue;
    }
    $lab_type_term = reset($lab_type_term);

    $contact_name = $row['firstname'] . ' ' . $row['surname'];
    $contact_email = $row['email'];

    $matrix_entries = [];
    $paragraphs_to_create = [];
    foreach ($headers as $column) {
      if (!str_contains($column, '__')) {
        continue;
      }

      if (empty(trim($row[$column]))) {
        continue;
      }

      [$domain, $info] = explode('__', $column);
      $domain = trim($domain);

      if (str_contains($info, 'chem.')) {
        $info = trim(str_replace('chem.', '', $info));
        $paragraphs_to_create[$domain]['field_substance_group_multiple'][] = $map[$info] ?? $info;
      }
      elseif (str_contains($info, 'envmatrx.')) {
        $info = trim(str_replace('envmatrx.', '', $info));
        $paragraphs_to_create[$domain]['field_sampling_type_multiple'][] = $map[$info] ?? $info;
      }
      elseif (str_contains($info, 'stress_addinfo')) {
        $paragraphs_to_create[$domain]['field_additional_information'] = $row[$column];
      }
      elseif (str_contains($info, 'appr.')) {
        $info = str_replace('appr.', '', $info);
        $paragraphs_to_create[$domain]['field_approaches'][] = trim($info);
      }
    }

    foreach ($paragraphs_to_create as $domain => $info) {
      $domain_term = $term_storage->loadByProperties([
        'vid' => 'lab_domains',
        'machine_name' => $domain,
      ]);
      $domain_term = reset($domain_term);

      $substance_groups_terms = [];
      foreach ($info['field_substance_group_multiple'] ?? [] as $id) {
        $term = $term_storage->loadByProperties([
          'vid' => 'substance_groups',
          'machine_name' => $id,
        ]);
        $term = reset($term);
        $substance_groups_terms[] = $term;
      }

      $sampling_types_terms = [];
      foreach ($info['field_sampling_type_multiple'] ?? [] as $id) {
        $term = $term_storage->loadByProperties([
          'vid' => 'sampling_types',
          'machine_name' => $id,
        ]);
        $term = reset($term);
        $sampling_types_terms[] = $term;
      }

      $approaches_terms = [];
      foreach ($info['field_approaches'] ?? [] as $id) {
        $term = $term_storage->loadByProperties([
          'vid' => 'lab_approaches',
          'machine_name' => $id,
        ]);
        $term = reset($term);
        $approaches_terms[] = $term;
      }

      $additional_information = $info['field_additional_information'] ?? NULL;

      /** @var \Drupal\paragraphs\ParagraphInterface $matrix_entry */
      $matrix_entry = $paragraph_storage->create([
        'type' => 'ecotoxicology',
        'field_domain' => $domain_term,
        'field_approaches' => $approaches_terms,
        'field_sampling_type_multiple' => $sampling_types_terms,
        'field_substance_group_multiple' => $substance_groups_terms,
        'field_additional_information' => $additional_information,
      ]);
      $matrix_entry->save();
      $matrix_entries[] = [
        'target_id' => $matrix_entry->id(),
        'target_revision_id' => $matrix_entry->getRevisionId(),
      ];
    }

    $lab = $node_storage->create([
      'type' => 'laboratory',
      'title' => $title,
      'field_institute_name' => $institute,
      'field_country' => $country_term,
      'field_address_data' => $address,
      'field_city' => $city,
      'field_coordinates' => [
        'lat' => $latitude,
        'lng' => $longitude,
      ],
      'field_lab_type' => $lab_type_term,
      'field_contact_name' => $contact_name,
      'field_contact_email' => $contact_email,
      'field_substances_matrix' => $matrix_entries,
      'field_external_id' => $external_id,
      'field_lab_category' => 'ecotox',
    ]);
    $lab->save();
  }
}

/**
 * Migrate lab contacts.
 */
function parc_core_deploy_ecotox_contacts() {
  $node_storage = \Drupal::entityTypeManager()
    ->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()
    ->getStorage('paragraph');

  $results = $node_storage
    ->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'laboratory')
    ->condition('field_lab_category', 'ecotox')
    ->execute();

  foreach ($results as $result) {
    $result = $node_storage->load($result);

    // Skip nodes that already have the new field populated.
    if (!$result->get('field_lab_contacts')->isEmpty()) {
      continue;
    }

    $contact_names = $result->get('field_contact_name')->value;
    $contact_emails = $result->get('field_contact_email')->value;

    // If either field is empty, skip this node.
    if (empty($contact_names) || empty($contact_emails)) {
      continue;
    }

    // Create a new paragraph item.
    $paragraph = $paragraph_storage->create([
      'type' => 'contact',
      'field_name' => [
        'value' => $contact_names,
      ],
      'field_email' => [
        'value' => $contact_emails,
      ],
    ]);

    // Save the paragraph item.
    $paragraph->save();

    // Add the paragraph item to the node's field_contacts field.
    $result->get('field_lab_contacts')->appendItem($paragraph);

    // Save the node.
    $result->save();
  }
}

/**
 * Migrate lab contacts.
 */
function parc_core_deploy_water_contacts() {
  $node_storage = \Drupal::entityTypeManager()
    ->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()
    ->getStorage('paragraph');

  $results = $node_storage
    ->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'laboratory')
    ->condition('field_lab_category', 'water')
    ->execute();

  foreach ($results as $result) {
    $result = $node_storage->load($result);

    // Skip nodes that already have the new field populated.
    if (!$result->get('field_lab_contacts')->isEmpty()) {
      continue;
    }

    $contact_names = $result->get('field_contact_name')->value;
    $contact_emails = $result->get('field_contact_email')->value;

    // If either field is empty, skip this node.
    if (empty($contact_names) || empty($contact_emails)) {
      continue;
    }

    // Create a new paragraph item.
    $paragraph = $paragraph_storage->create([
      'type' => 'contact',
      'field_name' => [
        'value' => $contact_names,
      ],
      'field_email' => [
        'value' => $contact_emails,
      ],
    ]);

    // Save the paragraph item.
    $paragraph->save();

    // Add the paragraph item to the node's field_contacts field.
    $result->get('field_lab_contacts')->appendItem($paragraph);

    // Save the node.
    $result->save();
  }
}

/**
 * Create "Promoting the circular economy through safe materials" project topic.
 */
function parc_core_deploy_circular_economy_topic() {
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');

  if ($term_storage->load(1808)) {
    return;
  }

  $term_storage->create([
    'tid' => 1808,
    'vid' => 'project_topics',
    'name' => 'Promoting the circular economy through safe materials',
    'weight' => 3,
  ])->save();
}

/**
 * Set field_color for news_category terms.
 */
function parc_core_deploy_news_category_colors() {
  $colors = [
    'Risk assessment' => '#1C85FF',
    'General' => '#8631A7',
    'Building capacities' => '#E45C4D',
    'Science to policy' => '#008475',
    'What’s on' => '#008475',
  ];

  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  foreach ($colors as $name => $color) {
    $terms = $term_storage->loadByProperties([
      'vid' => 'news_category',
      'name' => $name,
    ]);
    if (empty($terms)) {
      continue;
    }

    /** @var \Drupal\taxonomy\TermInterface $term */
    $term = reset($terms);
    $term->set('field_color', ['color' => $color]);
    $term->save();
  }
}

/**
 * Migrate article items into field_paragraphs.
 */
function parc_core_deploy_migrate_article_paragraphs() {
  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $nids = $node_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'article')
    ->execute();

  foreach ($nids as $nid) {
    /** @var \Drupal\node\NodeInterface $node */
    $node = $node_storage->load($nid);
    if (!$node) {
      continue;
    }

    if (!$node->get('field_paragraphs')->isEmpty()) {
      continue;
    }

    $paragraphs = [];

    if (!$node->get('body')->isEmpty()) {
      $body = $node->get('body')->first()->getValue();
      $text_paragraph = $paragraph_storage->create([
        'type' => 'text',
        'field_body' => [
          'value' => _parc_core_article_body_to_restricted($body['value']),
          'format' => 'restricted_html',
        ],
      ]);
      $text_paragraph->save();
      $paragraphs[] = $text_paragraph;
    }

    if (!$node->get('field_slideshow_items')->isEmpty()) {
      $media_items = $node->get('field_slideshow_items')->getValue();
      $carousel_paragraph = $paragraph_storage->create([
        'type' => 'media_carousel',
        'field_carousel_items' => $media_items,
        'field_carousel_width' => 'medium',
      ]);
      $carousel_paragraph->save();
      $paragraphs[] = $carousel_paragraph;
    }

    if (empty($paragraphs)) {
      continue;
    }

    foreach ($paragraphs as $paragraph) {
      $node->get('field_paragraphs')->appendItem($paragraph);
    }

    $node->setNewRevision(FALSE);
    $node->save();
  }
}

/**
 * Re-import air, water and ecotox labs from the 2026-10-13 CSV exports.
 */
function parc_core_deploy_reimport_air_water_ecotox_labs() {
  parc_core_deploy_update_hbm_labs_import();
  parc_core_deploy_water_matrix();
  parc_core_deploy_eco_matrix();

  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $labs = $node_storage->loadByProperties([
    'type' => 'laboratory',
    'field_lab_category' => ['air', 'water', 'ecotox'],
  ]);
  foreach ($labs as $lab) {
    $contact_names = $lab->get('field_contact_name')->value;
    if (empty($contact_names)) {
      continue;
    }

    $contact_names = explode(';', $contact_names);
    $contact_emails = explode(';', $lab->get('field_contact_email')->value ?? '');
    foreach ($contact_names as $delta => $contact_name) {
      $paragraph = $paragraph_storage->create([
        'type' => 'contact',
        'field_name' => trim($contact_name),
        'field_email' => trim($contact_emails[$delta] ?? ''),
      ]);
      $paragraph->save();
      $lab->get('field_lab_contacts')->appendItem($paragraph);
    }
    $lab->save();
  }
}

/**
 * Assign existing videos to the "Interviews" playlist.
 */
function parc_core_deploy_video_playlist() {
  $node_storage = \Drupal::entityTypeManager()->getStorage('node');
  $nids = $node_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'video')
    ->notExists('field_playlist')
    ->execute();

  foreach ($node_storage->loadMultiple($nids) as $node) {
    $node->set('field_playlist', 'interviews');
    // Videos were redirected to /videos before, so they have no alias and
    // their pathauto state is "skip".
    $node->path->pathauto = PathautoState::CREATE;
    $node->save();
  }
}

/**
 * Prepares migrated article HTML for the Restricted HTML text format.
 */
function _parc_core_article_body_to_restricted(string $html): string {
  $html = preg_replace(
    ['#<b(\s[^>]*)?>#i', '#</b>#i', '#<i(\s[^>]*)?>#i', '#</i>#i'],
    ['<strong>', '</strong>', '<em>', '</em>'],
    $html
  );

  $html = preg_replace_callback('#<drupal-media\b([^>]*)>#i', function (array $matches) {
    $attributes = preg_replace('#\s+data-view-mode\s*=\s*(["\'])[^"\']*\1#i', '', $matches[1]);
    return '<drupal-media' . $attributes . ' data-view-mode="embed_medium">';
  }, $html);

  $html = _parc_core_article_img_to_media($html);

  return _parc_core_article_inline_spacing_to_class($html);
}

/**
 * Replaces raw <img> tags (stripped by Restricted HTML) with media embeds.
 */
function _parc_core_article_img_to_media(string $html): string {
  return preg_replace_callback('#(?:<center>\s*)?<img\b([^>]*)>(?:\s*</center>)?#i', function (array $matches) {
    if (!preg_match('#\ssrc\s*=\s*"([^"]*)"#i', $matches[1], $src)) {
      return $matches[0];
    }

    $url = parse_url(html_entity_decode($src[1]));
    $host = preg_replace('#^www\.#', '', $url['host'] ?? 'eu-parc.eu');
    $prefix = '/sites/default/files/';
    if ($host !== 'eu-parc.eu' || !str_starts_with($url['path'] ?? '', $prefix)) {
      return $matches[0];
    }

    $uri = 'public://' . rawurldecode(substr($url['path'], strlen($prefix)));
    if (!file_exists($uri)) {
      return $matches[0];
    }

    $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
    $file = reset($files);
    if (!$file) {
      $file = File::create(['uri' => $uri, 'status' => 1, 'uid' => 1]);
      $file->save();
    }

    $alt = preg_match('#\salt\s*=\s*"([^"]*)"#i', $matches[1], $alt_match) ? trim(html_entity_decode($alt_match[1])) : '';
    if ($alt === '' || $alt === '...') {
      $alt = pathinfo($uri, PATHINFO_FILENAME);
    }

    $media_storage = \Drupal::entityTypeManager()->getStorage('media');
    $media = $media_storage->loadByProperties([
      'bundle' => 'image',
      'field_media_image.target_id' => $file->id(),
    ]);
    $media = reset($media);
    if (!$media) {
      $media = Media::create([
        'bundle' => 'image',
        'name' => pathinfo($uri, PATHINFO_FILENAME),
        'uid' => 1,
        'field_media_image' => [
          'target_id' => $file->id(),
          'alt' => $alt,
        ],
      ]);
      $media->save();
    }

    return '<drupal-media data-entity-type="media" data-entity-uuid="' . $media->uuid() . '" data-align="center" data-view-mode="embed_medium"></drupal-media>';
  }, $html);
}

/**
 * Converts inline paragraph margins (stripped by Restricted HTML) to classes.
 */
function _parc_core_article_inline_spacing_to_class(string $html): string {
  return preg_replace_callback('#<p\b([^>]*)>#i', function (array $matches) {
    $attributes = $matches[1];
    if (!preg_match('#\sstyle\s*=\s*"([^"]*)"#i', $attributes, $style)) {
      return $matches[0];
    }
    $attributes = str_replace($style[0], '', $attributes);
    if (!preg_match('#margin-bottom\s*:\s*(\d+)px#i', $style[1], $margin) || (int) $margin[1] > 10) {
      return '<p' . $attributes . '>';
    }
    if (preg_match('#\sclass\s*=\s*"([^"]*)"#i', $attributes, $class)) {
      return '<p' . str_replace($class[0], ' class="' . trim($class[1] . ' mb-10') . '"', $attributes) . '>';
    }
    return '<p class="mb-10"' . $attributes . '>';
  }, $html);
}

/**
 * Restricted HTML text format and medium-sized media.
 */
function parc_core_deploy_article_paragraphs_restricted_medium() {
  $node_storage = \Drupal::entityTypeManager()->getStorage('node');

  $nids = $node_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'article')
    ->execute();

  $updated = 0;
  foreach ($node_storage->loadMultiple($nids) as $node) {
    if (!$node->hasField('field_paragraphs')) {
      continue;
    }

    /** @var \Drupal\paragraphs\ParagraphInterface $paragraph */
    foreach ($node->get('field_paragraphs')->referencedEntities() as $paragraph) {
      $changed = FALSE;

      if ($paragraph->bundle() === 'text' && !$paragraph->get('field_body')->isEmpty()) {
        $body = $paragraph->get('field_body')->first()->getValue();
        $value = _parc_core_article_body_to_restricted($body['value']);
        if ($value !== $body['value'] || $body['format'] !== 'restricted_html') {
          $paragraph->set('field_body', [
            'value' => $value,
            'format' => 'restricted_html',
          ]);
          $changed = TRUE;
        }
      }

      if ($paragraph->bundle() === 'media_carousel' && $paragraph->get('field_carousel_width')->value !== 'medium') {
        $paragraph->set('field_carousel_width', 'medium');
        $changed = TRUE;
      }

      if ($changed) {
        $paragraph->setNewRevision(FALSE);
        $paragraph->save();
        $updated++;
      }
    }
  }

  return t('Updated @count article paragraphs.', ['@count' => $updated]);
}

/**
 * Restore article text spacing lost when inline styles were stripped.
 */
function parc_core_deploy_article_paragraphs_spacing() {
  $node_storage = \Drupal::entityTypeManager()->getStorage('node');

  $nids = $node_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'article')
    ->execute();

  $updated = 0;
  foreach ($node_storage->loadMultiple($nids) as $node) {
    if (!$node->hasField('field_paragraphs')) {
      continue;
    }

    /** @var \Drupal\paragraphs\ParagraphInterface $paragraph */
    foreach ($node->get('field_paragraphs')->referencedEntities() as $paragraph) {
      if ($paragraph->bundle() !== 'text' || $paragraph->get('field_body')->isEmpty()) {
        continue;
      }

      $body = $paragraph->get('field_body')->first()->getValue();
      $value = _parc_core_article_inline_spacing_to_class($body['value']);
      if ($value === $body['value']) {
        continue;
      }

      $paragraph->set('field_body', [
        'value' => $value,
        'format' => $body['format'],
      ]);
      $paragraph->setNewRevision(FALSE);
      $paragraph->save();
      $updated++;
    }
  }

  return t('Updated @count article paragraphs.', ['@count' => $updated]);
}

/**
 * Convert raw <img> tags in article text paragraphs to media embeds.
 */
function parc_core_deploy_article_paragraphs_images() {
  $paragraph_storage = \Drupal::entityTypeManager()->getStorage('paragraph');

  $ids = $paragraph_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition('type', 'text')
    ->condition('parent_type', 'node')
    ->condition('field_body.value', '<img', 'CONTAINS')
    ->execute();

  $updated = 0;
  /** @var \Drupal\paragraphs\ParagraphInterface $paragraph */
  foreach ($paragraph_storage->loadMultiple($ids) as $paragraph) {
    $parent = $paragraph->getParentEntity();
    if (!$parent || $parent->bundle() !== 'article') {
      continue;
    }

    $body = $paragraph->get('field_body')->first()->getValue();
    $value = _parc_core_article_img_to_media($body['value']);
    if ($value === $body['value']) {
      continue;
    }

    $paragraph->set('field_body', [
      'value' => $value,
      'format' => $body['format'],
    ]);
    $paragraph->setNewRevision(FALSE);
    $paragraph->save();
    $updated++;
  }

  return t('Updated @count article paragraphs.', ['@count' => $updated]);
}

/**
 * Add a Vimeo link to the header social block.
 */
function parc_core_deploy_header_vimeo_link() {
  $blocks = \Drupal::entityTypeManager()
    ->getStorage('block_content')
    ->loadByProperties(['uuid' => '3d1bf4a3-4164-478c-89cf-e6628c73b8bd']);
  /** @var \Drupal\block_content\BlockContentInterface $block */
  $block = reset($blocks);
  if (!$block) {
    return;
  }

  $body = $block->get('body')->first()?->getValue() ?? ['value' => '', 'format' => 'basic_html'];
  if (str_contains($body['value'], 'vimeo.com')) {
    return;
  }

  $body['value'] .= "\n\n" . '<p class="mb-0"><a target="_blank" href="https://vimeo.com/parceuropeanpartnership" aria-label="Vimeo"><svg fill="none" height="auto" viewbox="0 0 24 24" width="14" xmlns="http://www.w3.org/2000/svg"><path d="M23.9765 6.4168c-.105 2.338-1.739 5.5429-4.894 9.6088-3.2679 4.247-6.0258 6.3699-8.2898 6.3699-1.409 0-2.578-1.294-3.553-3.881l-1.9179-7.1138c-.719-2.584-1.488-3.878-2.312-3.878-.179 0-.806.378-1.881 1.132L0 7.2668a315.065 315.065 0 0 0 3.501-3.1279c1.579-1.368 2.765-2.085 3.5539-2.159 1.867-.18 3.016 1.1 3.447 3.838.465 2.953.789 4.789.971 5.507.539 2.45 1.131 3.674 1.776 3.674.502 0 1.256-.796 2.265-2.385 1.004-1.589 1.54-2.797 1.612-3.628.144-1.371-.395-2.061-1.614-2.061-.574 0-1.167.121-1.777.391 1.186-3.868 3.434-5.757 6.762-5.637 2.473.06 3.628 1.664 3.493 4.797z" fill="black" opacity="0.5"></path></svg> </a></p>' . "\n";
  $block->set('body', $body);
  $block->save();
}

/**
 * Create the "Understanding the chemicals in our bodies" page (node 3157).
 *
 * The node is themed by node--3157--full.html.twig. The studies data is
 * placeholder until the real data is delivered.
 */
function parc_core_deploy_aligned_studies_page() {
  $assets = \Drupal::service('extension.list.module')->getPath('parc_core') . '/assets';
  $paragraphs = \Drupal::entityTypeManager()->getStorage('paragraph');
  $text = fn($value) => $paragraphs->create([
    'type' => 'text',
    'field_body' => ['value' => $value, 'format' => 'restricted_html'],
  ]);
  $two_column = fn($left, $right, $values = []) => $paragraphs->create($values + [
    'type' => 'two_column',
    'field_content_left' => [$text($left)],
    'field_content_right' => [$text($right)],
  ]);

  $destination = 'public://aligned-studies-timeline.svg';
  \Drupal::service('file_system')->copy("$assets/aligned-studies-timeline.svg", $destination, FileExists::Replace);
  $file = File::create(['uri' => $destination, 'status' => 1]);
  $file->save();
  $timeline = Media::create([
    'bundle' => 'vector',
    'name' => 'PARC Aligned Studies timeline',
    'field_media_image_1' => [
      'target_id' => $file->id(),
      'alt' => 'Timeline of the PARC Aligned Studies: sampling period, chemical analysis, data processing and results reporting, 2024 to 2029',
    ],
  ]);
  $timeline->save();

  $matters = 'PARC Aligned Studies matters to bridge the gap between academic research and chemical policy by producing standardised and actionable evidence that regulators can directly use.';
  $node = Node::create([
    'nid' => 3157,
    'type' => 'basic_page',
    'title' => 'Understanding the chemicals in our bodies',
    'status' => 0,
    'uid' => 1,
    'field_paragraphs_in' => [
      $two_column(
        "<p>The PARC Aligned Studies bring together human biomonitoring research from 25 European countries to improve our understanding of chemical exposure in the general population and its potential implications for human health. By analysing biological samples from children, teenagers and adults, the studies measure the levels of selected chemicals in the human body, providing insight into people's internal exposure from different sources, including food, drinking water, air and everyday products.</p>",
        '<p>Using harmonised study protocols and quality-assured analytical methods, the initiative aims to generate reliable and comparable data across European countries.<br>These data will help identify geographical and temporal differences in exposure, improve understanding of exposure sources and chemical mixtures, investigate associations between chemical exposure and early adverse health effects, and support the identification of emerging chemicals of concern. Ultimately, the findings will contribute to evaluating the effectiveness of existing chemical policies and strengthening evidence-based regulatory action to better protect human health.</p>',
      ),
      $paragraphs->create([
        'type' => 'studies_overview',
        'field_title' => 'Overview of the studies',
        'field_studies_data' => file_get_contents("$assets/aligned-studies-sample.json"),
      ]),
      $two_column(
        '<p>The Aligned Studies follow a coordinated, multi-year process involving several interconnected stages.<br>First, biological samples and relevant information are collected from participants according to harmonised study protocols. The samples are then analysed in laboratories to determine concentrations of selected chemical biomarkers.</p>',
        '<p>The resulting data undergo quality control, harmonisation and statistical analysis to ensure consistency and comparability across participating countries.<br>Finally, the findings are interpreted, consolidated and reported, providing a comprehensive overview of chemical exposure in the European population.</p>',
        ['field_title' => 'How does it work'],
      ),
      $paragraphs->create([
        'type' => 'chemicals_studies_chart',
        'field_image' => $timeline,
      ]),
      $two_column("<p>$matters</p>", "<p>$matters</p>", ['field_background_color' => ['color' => '#C8E1FF']]),
    ],
  ]);
  $node->enforceIsNew();
  $node->save();
}
