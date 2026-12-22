<?php

namespace Hubleto\Framework\Db\Column;

use DateTime;

class Date extends \Hubleto\Framework\Column
{

  protected string $type = 'date';
  protected string $sqlDataType = 'date';
  protected string $searchAlgorithm = 'date';
  protected string $textAlign = 'right';

  /**
   * An empty or invalid value is NULL (`new DateTime('')` would be today).
   */
  public function normalize(mixed $value): mixed
  {
    if ($value === null || $value === false) return null;
    if ($value instanceof \DateTimeInterface) return $value->format("Y-m-d");

    $value = trim((string) $value);
    if ($value === '' || $value === '0' || str_starts_with($value, '0000-00-00')) return null;

    try {
      $date = new DateTime($value);
    } catch (\Throwable $e) {
      return null;
    }

    return $date->format("Y-m-d");
  }

  public function sqlIndexString(string $table, string $columnName): string
  {
    return "index `{$columnName}` (`{$columnName}`)";
  }

}