<?php

namespace Drupal\parc_core\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Checks the studies overview JSON against the shape the theme renders.
 */
#[Constraint(
  id: 'StudiesData',
  label: new TranslatableMarkup('Studies overview data', [], ['context' => 'Validation']),
)]
class StudiesDataConstraint extends SymfonyConstraint {

}
