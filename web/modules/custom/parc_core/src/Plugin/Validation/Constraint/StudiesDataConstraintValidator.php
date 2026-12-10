<?php

namespace Drupal\parc_core\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Locale\CountryManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the StudiesData constraint.
 *
 * Every problem is reported, prefixed with where it was found, so an editor
 * can fix the whole document in one go.
 */
class StudiesDataConstraintValidator extends ConstraintValidator implements ContainerInjectionInterface {

  public function __construct(protected CountryManagerInterface $countryManager) {}

  public static function create(ContainerInterface $container) {
    return new static($container->get('country_manager'));
  }

  public function validate(mixed $items, Constraint $constraint): void {
    foreach ($items as $item) {
      try {
        $data = json_decode($item->value, TRUE, flags: JSON_THROW_ON_ERROR);
      }
      catch (\JsonException $e) {
        $this->context->addViolation('Invalid JSON: ' . $e->getMessage());
        continue;
      }
      foreach ($this->errors($data) as $error) {
        $this->context->addViolation($error);
      }
    }
  }

  /**
   * Lists what is wrong with the decoded data.
   */
  protected function errors(mixed $data): \Generator {
    $text = fn($value) => is_string($value) && trim($value) !== '';
    $texts = fn($value) => is_array($value) && array_is_list($value)
      && count(array_filter($value, $text)) == count($value);

    $groups = $data['age_groups'] ?? NULL;
    if (!is_array($groups) || !$groups || array_is_list($groups)) {
      yield '"age_groups" must be an object of age groups keyed by id.';
      $groups = [];
    }
    foreach ($groups as $id => $group) {
      if (!$text($group['label'] ?? NULL) || !$text($group['ages'] ?? NULL)) {
        yield "Age group \"$id\" needs a \"label\" and \"ages\".";
      }
    }

    $studies = $data['studies'] ?? NULL;
    if (!is_array($studies) || !array_is_list($studies)) {
      yield '"studies" must be a list of studies.';
      return;
    }
    $countries = $this->countryManager->getList();
    foreach ($studies as $i => $study) {
      $where = sprintf('Study %d (%s)', $i + 1, is_string($study['name'] ?? NULL) ? $study['name'] : 'no name');
      if (!is_array($study)) {
        yield "$where must be an object.";
        continue;
      }
      $keys = ['name', 'ages', 'design', 'sampling_method', 'population', 'institute'];
      foreach ($keys as $key) {
        if (!$text($study[$key] ?? NULL)) {
          yield "$where: \"$key\" must be a non-empty text.";
        }
      }
      if (!isset($countries[$study['country'] ?? NULL])) {
        yield "$where: \"country\" must be an ISO 3166-1 alpha-2 code, such as \"AT\".";
      }
      if (!isset($groups[$study['age_group'] ?? NULL])) {
        yield "$where: \"age_group\" must be one of: " . implode(', ', array_keys($groups)) . '.';
      }
      if (!is_int($study['participants'] ?? NULL) || $study['participants'] < 1) {
        yield "$where: \"participants\" must be a positive whole number.";
      }
      $sampling = $study['sampling'] ?? NULL;
      if (!is_array($sampling) || count($sampling) != 2 || !array_is_list($sampling)
        || !is_int($sampling[0]) || !is_int($sampling[1]) || $sampling[0] > $sampling[1]) {
        yield "$where: \"sampling\" must be [start year, end year].";
      }
      foreach (['matrices', 'chemicals'] as $key) {
        if (!$texts($study[$key] ?? NULL)) {
          yield "$where: \"$key\" must be a list of texts.";
        }
      }
      if (!is_bool($study['effect_biomarkers'] ?? NULL)) {
        yield "$where: \"effect_biomarkers\" must be true or false.";
      }
      if (isset($study['level']) && !$text($study['level'])) {
        yield "$where: \"level\" must be a non-empty text.";
      }
      if (isset($study['tags']) && !$texts($study['tags'])) {
        yield "$where: \"tags\" must be a list of texts.";
      }
      if (isset($study['url']) && !filter_var($study['url'], FILTER_VALIDATE_URL)) {
        yield "$where: \"url\" must be an absolute URL.";
      }
    }
  }

}
