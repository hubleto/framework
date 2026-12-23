<?php

namespace Hubleto\Framework\Controllers\Api\Record;

class Delete extends \Hubleto\Framework\Controllers\ApiController {

  public \Hubleto\Framework\Model $model;

  function __construct()
  {
    parent::__construct();

    $model = $this->router()->urlParamAsString('model');
    // $this->permission = $model . ':Read';
    $this->model = $this->getModel($model);
  }

  public function response(): array
  {
    $ok = false;
    $rowsAffected = 0;
    $id = $this->router()->urlParamAsInteger('id');

    $this->permissionsManager()->checkModelPermittedForActiveUser($this->router()->urlParamAsString('model'));

    if ($this->config()->getAsBool('encryptRecordIds')) {
      $hash = $this->router()->urlParamAsString('hash');
      $ok = $hash == \Hubleto\Framework\Helper::encrypt($this->router()->urlParamAsString('id'), '', true);
    } else {
      $ok = $id > 0;
    }

    if ($ok) {

      $error = '';
      $errorHtml = '';
      try {
        $this->model->onBeforeDelete((int) $id);
        $rowsAffected = $this->model->record->recordDelete($id);
        $this->model->onAfterDelete((int) $id);
      } catch (\Hubleto\Framework\Exceptions\RecordSaveException $e) {
        throw $e;
      } catch (\Illuminate\Database\QueryException $e) {
        // integrity constraint violation: other records depend on this one
        if ((string) ($e->errorInfo[0] ?? $e->getCode()) == '23000') {
          throw new \Exception($this->translate('The record cannot be deleted because other records depend on it. Delete or change the dependent records first.'));
        }
        throw new \Exception($this->renderer()->renderExceptionHtml($e, [$this->model]));
      } catch (\Throwable $e) {
        $error = $e->getMessage();
        $errorHtml = $this->renderer()->renderExceptionHtml($e, [$this->model]);
        throw new \Exception($errorHtml);
      }

      if ($rowsAffected <= 0) {
        return [
          'id' => $id,
          'status' => 'error',
          'message' => $this->translate('The record was not deleted.'),
        ];
      }

      $return = [
        'id' => $id,
        'status' => true,
      ];

      // if ($error) $return['error'] = $error;
      // if ($errorHtml) $return['errorHtml'] = $errorHtml;

      return $return;
    } else {
      return [
        'id' => $id,
        'status' => false,
      ];
    }
  }

}
