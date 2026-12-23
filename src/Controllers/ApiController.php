<?php

namespace Hubleto\Framework\Controllers;

use Hubleto\Framework\Exceptions\RecordSaveException;

class ApiController extends \Hubleto\Framework\Controller
{
  public int $returnType = self::RETURN_TYPE_JSON;
  public bool $permittedForAllUsers = true;
  public bool $disableLogUsage = true;

  public function response(): array
  {
    return [];
  }

  public function renderJson(): array
  {
    try {
      return $this->response();
    } catch (\Hubleto\Framework\Exceptions\NotEnoughPermissionsException $e) {
      http_response_code(403);

      return [
        'status' => 'error',
        'code' => $e->getCode(),
        'message' => $e->getMessage(),
      ];
    } catch (RecordSaveException $e) {
      http_response_code(422);

      return [
        'status' => 'error',
        'code' => $e->getCode(),
        'message' => $e->getMessage(),
        'invalidInputs' => $e->invalidInputs,
      ];
    } catch (\Throwable $e) {
      http_response_code(400);

      return [
        'status' => 'error',
        'code' => $e->getCode(),
        'message' => $e->getMessage(),
      ];
    }
  }
}
