<?php

namespace Hubleto\Framework\Db\Column;

use DateTime as DT;

class DateTime extends \Hubleto\Framework\Column
{

  protected string $type = 'datetime';
  protected string $sqlDataType = 'datetime';
  protected string $searchAlgorithm = 'datetime';
  protected string $textAlign = 'right';

  /**
   * An empty or invalid value is NULL. Before, `new DateTime('')` turned an empty value
   * into the current time, so saving a form with an empty date-time field filled it in.
   */
  public function normalize(mixed $value): mixed
  {
    if ($value === null || $value === false) return null;
    if ($value instanceof \DateTimeInterface) return $value->format("Y-m-d H:i:s");

    $value = trim((string) $value);
    if ($value === '' || $value === '0' || str_starts_with($value, '0000-00-00')) return null;

    try {
      $date = new DT($value);
    } catch (\Throwable $e) {
      return null;
    }

    return $date->format("Y-m-d H:i:s");
  }

  public function sqlIndexString(string $table, string $columnName): string
  {
    return "index `{$columnName}` (`{$columnName}`)";
  }

}