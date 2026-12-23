<?php declare(strict_types=1);

namespace Hubleto\Framework\Controllers\Api\Record;

class SaveJunction extends \Hubleto\Framework\Controllers\ApiController
{

  public function renderJson(): array
  {
    $junctionModel = $this->router()->urlParamAsString('junctionModel');
    $junctionSourceColumn = $this->router()->urlParamAsString('junctionSourceColumn');
    $junctionDestinationColumn = $this->router()->urlParamAsString('junctionDestinationColumn');
    $junctionSourceRecordId = $this->router()->urlParamAsInteger('junctionSourceRecordId');
    $junctionDestinationRecordId = $this->router()->urlParamAsInteger('junctionDestinationRecordId');

    try {
      $this->permissionsManager()->checkModelPermittedForActiveUser($junctionModel);
    } catch (\Hubleto\Framework\Exceptions\NotEnoughPermissionsException $e) {
      http_response_code(403);
      return ['status' => 'error', 'message' => $e->getMessage()];
    }

    $jModel = $this->getModel($junctionModel);

    $tmp = $jModel
      ->record
      ->where($junctionSourceColumn, $junctionSourceRecordId)
      ->where($junctionDestinationColumn, $junctionDestinationRecordId)
      ->get()?->toArray()
    ;

    if (is_array($tmp) && count($tmp) == 0) {
      $jModel->record->recordCreate([
        $junctionSourceColumn => $junctionSourceRecordId,
        $junctionDestinationColumn => $junctionDestinationRecordId,
      ]);
    }

    return [];
  }
}
