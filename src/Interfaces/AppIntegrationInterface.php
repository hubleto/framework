<?php declare(strict_types=1);

namespace Hubleto\Framework\Interfaces;

/**
 * Service of an app which collects integrations of other apps with this app,
 * e.g. calendars registered by apps in their `Integrations\Calendar` class.
 *
 * Integrations of other apps are loaded lazily: getters of the service call lazyLoadIntegrations()
 * before they read registered items, so integrations are not loaded in requests which do not need them.
 */
interface AppIntegrationInterface
{

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void;

  /**
   * Loads integrations of all enabled apps with this app (calls AppManager::initIntegrations()).
   * Each integration is initialized only once, so it is safe to call it in every getter.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void;

}
