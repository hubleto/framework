<?php

namespace Hubleto\Framework\Controllers\Api\Form;

class DescribeAndLoad extends \Hubleto\Framework\Controllers\ApiController {
  public \Hubleto\Framework\Model $model;
  public bool $permittedForAllUsers = true;

  function __construct()
  {
    parent::__construct();

    $model = $this->router()->urlParamAsString('model');
    // $this->permission = $model . ':Read';
    $this->model = $this->getModel($model);
  }

  public function response(): array
  {
    try {
      $description = $this->model->describeForm()->toArray();
      $description = $this->eventManager()->fire('onAfterDescribeForm', [ $description ], $description);

      $record = [];

      $idEncrypted = $this->router()->urlParamAsString('id');
      $id = (int) \Hubleto\Framework\Helper::decrypt($idEncrypted);

      if ($id > 0) {
        $record = $this->model->record->loadFormData($id);
      }

      return [
        "description" => $description,
        "record" => $record,
      ];
    } catch (\Throwable $e) {
      var_dump($e->getMessage());
      var_dump($e->getTraceAsString());exit;
    }

  }
}
