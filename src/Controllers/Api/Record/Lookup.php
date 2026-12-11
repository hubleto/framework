<?php

namespace Hubleto\Framework\Controllers\Api\Record;

class Lookup extends \Hubleto\Framework\Controllers\ApiController {
  // path in the session where answers of lookups are cached
  public const SESSION_CACHE_PATH = 'lookupCache';

  // how long a cached answer is used, in seconds
  public const CACHE_LIFETIME = 300;

  public bool $hideDefaultDesktop = true;
  public bool $permittedForAllUsers = true;

  public string $modelClass = '';
  public \Hubleto\Framework\Model $model;

  function __construct()
  {
    parent::__construct();

    $this->modelClass = $this->router()->urlParamAsString('model');
    // $this->permission = $model . ':Read';
    $this->model = $this->getModel($this->modelClass);
  }

  public function response(): array
  {
    $search = $this->router()->urlParamAsString('search');

    // A search is never cached, it would fill the cache with an answer for every typed text.
    $useCache = empty($search);

    // Answers are cached in the session of the user: [model => [hash of params => answer]].
    $modelName = $this->model->fullName;

    // The answer depends on the user (read scope) and on the other parameters (filters of the app),
    // so each combination is cached separately. The form record is sent by every lookup in a form,
    // but only few lookups use it. Including it would give each record (and each edit) its own answer.
    $cacheParams = $this->router()->getUrlParams();
    unset($cacheParams['model']);
    if (!($this->model->record->lookupDependsOnFormRecord ?? false)) {
      unset($cacheParams['formRecord']);
    }
    $cacheParams['idUser'] = $this->authProvider()->getUserId();
    $cacheParamsHash = md5((string) json_encode($cacheParams));

    // answers cached before the last change of a record of the model are not used
    $invalidatedAt = $this->model->getLookupCacheInvalidatedAt();

    $dataFromCache = false;
    $data = [];

    if ($useCache) {
      $cache = $this->sessionManager()->get(self::SESSION_CACHE_PATH);
      $cachedAnswer = is_array($cache) ? ($cache[$modelName][$cacheParamsHash] ?? null) : null;
      if ($this->isCachedAnswerValid($cachedAnswer, $invalidatedAt)) {
        $data = $cachedAnswer['data'];
        $dataFromCache = true;
      }
    }

    if (!$dataFromCache) {
      // time of reading the data, so a record changed while reading invalidates this answer too
      $created = microtime(true);

      $query = $this->model->record->prepareLookupQuery($search);
      $dataRaw = $query->get()->toArray();

      if (is_array($dataRaw)) {
        $data = $this->model->record->prepareLookupData($dataRaw);
      }

      if ($useCache) {
        $cache = $this->sessionManager()->get(self::SESSION_CACHE_PATH);
        if (!is_array($cache)) $cache = [];

        // Expired answers are dropped, so the session does not grow.
        foreach ($cache as $cachedModelName => $cachedAnswers) {
          foreach ((array) $cachedAnswers as $paramsHash => $cachedAnswer) {
            if (!$this->isCachedAnswerValid($cachedAnswer, $cachedModelName == $modelName ? $invalidatedAt : 0)) {
              unset($cache[$cachedModelName][$paramsHash]);
            }
          }
          if (empty($cache[$cachedModelName])) unset($cache[$cachedModelName]);
        }

        $cache[$modelName][$cacheParamsHash] = [
          'created' => $created,
          'expiry' => time() + self::CACHE_LIFETIME,
          'data' => $data
        ];
        $this->sessionManager()->set(self::SESSION_CACHE_PATH, $cache);
      }
    }

    return $data;
  }

  private function isCachedAnswerValid(mixed $cachedAnswer, float $invalidatedAt): bool
  {
    if (!is_array($cachedAnswer)) return false;
    if (!isset($cachedAnswer['created'], $cachedAnswer['expiry'], $cachedAnswer['data'])) return false;
    return $cachedAnswer['expiry'] > time() && $cachedAnswer['created'] > $invalidatedAt;
  }

}
