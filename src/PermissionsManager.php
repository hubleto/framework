<?php

namespace Hubleto\Framework;

/**
 * Default manager for permissions before executing any controller.
 * *Note: Do not confuse with CRUD permissions implemented in model's getPermissions() method.*
 */
class PermissionsManager extends Core implements Interfaces\PermissionsManagerInterface
{

  protected bool $grantAllPermissions = false;
  protected array $permissionsData = [];
  public array $administratorRoles = [];
  public array $administratorTypes = [];

  protected string $permission = '';

  public function init(): void
  {
    $this->permissionsData = $this->loadPermissions();
    $this->expandPermissionGroups();
    $this->administratorRoles = $this->loadAdministratorRoles();
    $this->administratorTypes = $this->loadAdministratorTypes();
  }

  public function getPermission(): string
  {
    return $this->permission;
  }

  public function setPermission(string $permission): void
  {
    $this->permission = $permission;
  }

  public function createUserRoleModel(): Model
  {
    return $this->getModel(\Hubleto\Framework\Models\UserRole::class);
  }

  public function createRolePermissionModel(): Model
  {
    return $this->getModel(\Hubleto\Framework\Models\RolePermission::class);
  }

  public function DANGEROUS__grantAllPermissions(): void
  {
    $this->grantAllPermissions = true;
  }

  public function revokeGrantAllPermissions(): void
  {
    $this->grantAllPermissions = false;
  }

  public function loadAdministratorRoles(): array
  {
    return [];
  }

  public function loadAdministratorTypes(): array
  {
    return [];
  }

  public function expandPermissionGroups(): void
  {
    foreach ($this->permissionsData as $idUserRole => $permissionsByRole) {
      foreach ($permissionsByRole as $permission) {
        if (strpos($permission, ':') !== FALSE) {
          list($pGroup, $pGroupItems) = explode(':', $permission);
          if (strpos($pGroupItems, ',') !== FALSE) {
            $pGroupItemsArr = explode(',', $pGroupItems);
            if (count($pGroupItemsArr) > 1) {
              foreach ($pGroupItemsArr as $item) {
                $this->permissionsData[$idUserRole][] = $pGroup . ':' . $item;
              }
            }
          }
        }
      }
    }
  }

  public function set(string $permission, int $idUserRole, bool $isEnabled)
  {
    $this->config()->save(
      "permissions/{$idUserRole}/".str_replace("/", ":", $permission),
      $isEnabled ? "1" : "0"
    );
  }

  public function hasRole(int|string $role): bool
  {
    if (is_string($role)) {
      $userRoleModel = $this->createUserRoleModel();
      if ($userRoleModel) {
        /** @disregard P1012 */
        $idUserRoleByRoleName = array_flip($userRoleModel::USER_ROLES);
        $idRole = (int) $idUserRoleByRoleName[$role];
      } else {
        $idRole = 0;
      }
    } else {
      $idRole = (int) $role;
    }

    return in_array($idRole, $this->authProvider()->getUserRoles());
  }

  public function grantedForRole(string $permission, int|string $userRole): bool
  {
    if (empty($permission)) return TRUE;

    $granted = (bool) in_array($permission, (array) ($this->permissionsData[$userRole] ?? []));

    if (!$granted) {
    }

    return $granted;
  }

  public function granted(string $permission, array $userRoles = [], int $userType = 0): bool
  {
    if ($this->grantAllPermissions) {
      return true;
    } else {
      if (empty($permission)) return true;
      if (count($userRoles) == 0) $userRoles = $this->authProvider()->getUserRoles();
      if ($userType == 0) $userType = $this->authProvider()->getUserType();

      $granted = false;

      if (count(array_intersect($this->administratorRoles, $userRoles)) > 0) $granted = true;
      if (in_array($userType, $this->administratorTypes)) $granted = true;

      // check if the premission is granted for one of the roles of the user
      if (!$granted) {
        foreach ($userRoles as $userRole) {
          $granted = $this->grantedForRole($permission, $userRole);
          if ($granted) break;
        }
      }

      // check if the premission is granted "globally" (for each role)
      if (!$granted) {
        $granted = $this->grantedForRole($permission, 0);
      }

      return $granted;
    }

  }

  public function checkPermission(): void
  {
    $this->check($this->permission);
  }

  public function check(string $permission): void
  {
    if (!$this->granted($permission) && !$this->granted(str_replace('\\', '/', $permission))) {
      throw new Exceptions\NotEnoughPermissionsException("Not enough permissions ({$permission}).");
    }
  }

  /**
  * @return array<int, array<int, string>>
  */
  public function loadPermissions(): array
  {
    return [];
  }

  public function isAppPermittedForActiveUser(\Hubleto\Framework\Interfaces\AppInterface $app): bool
  {
    $userRoles = $this->authProvider()->getUserRoles();
    $userType = $this->authProvider()->getUserType();

    if (
      $this->grantAllPermissions
      || in_array($userType, $this->administratorTypes)
      || count(array_intersect($this->administratorRoles, $userRoles)) > 0
    ) {
      return true;
    }

    // apps restricted to administrators are not available to other users, even if they are
    // otherwise available to all users (e.g. Help or About)
    if ($this->isAppRestrictedToAdministrators((string) $app->namespace)) return false;

    if ($app->permittedForAllUsers) return true;

    $user = $this->authProvider()->getUser();
    $userApps = @json_decode($user['apps'], true);

    return is_array($userApps) && in_array($app->namespace, $userApps);
  }

  /**
   * True if the active user is an administrator (administrator type or role)
   * or if all permissions are granted (e.g. in CLI scripts).
   */
  public function isActiveUserAdministrator(): bool
  {
    if ($this->grantAllPermissions) return true;

    $userRoles = $this->authProvider()->getUserRoles();
    $userType = $this->authProvider()->getUserType();

    return in_array($userType, $this->administratorTypes)
      || count(array_intersect($this->administratorRoles, $userRoles)) > 0
    ;
  }

  /**
   * True if the app is available only to administrators. The apps are listed in the configuration
   * 'access/administratorOnlyApps' (array of app namespaces).
   */
  public function isAppRestrictedToAdministrators(string $appNamespace): bool
  {
    $appNamespace = trim(str_replace('/', '\\', $appNamespace), '\\');
    if ($appNamespace === '') return false;

    foreach ($this->config()->getAsArray('access/administratorOnlyApps') as $restrictedApp) {
      if (trim(str_replace('/', '\\', (string) $restrictedApp), '\\') === $appNamespace) return true;
    }
    return false;
  }

  /**
   * Throws NotEnoughPermissionsException if the controller belongs to an app that is restricted
   * to administrators and the active user is not an administrator. It covers also controllers
   * that are otherwise permitted for all users.
   */
  public function checkControllerAppForActiveUser(object $controller): void
  {
    if ($this->isActiveUserAdministrator()) return;

    $class = trim(get_class($controller), '\\');
    if (!preg_match('/^(.*?)\\\\Controllers\\\\/', $class, $m)) return;

    if ($this->isAppRestrictedToAdministrators($m[1])) {
      throw new Exceptions\NotEnoughPermissionsException(
        $this->translate("You don't have permissions to access this module.")
      );
    }
  }

  /**
   * Returns the namespace of the app to which the model class belongs,
   * e.g. 'Hubleto\App\Community\Customers' for 'Hubleto/App/Community/Customers/Models/Customer'.
   */
  public function getAppNamespaceOfModel(string $modelClass): string
  {
    $modelClass = trim(str_replace('/', '\\', $modelClass), '\\');
    if (preg_match('/^(.*?)\\\\Models\\\\/', $modelClass, $m)) return $m[1];
    return '';
  }

  /**
   * Checks whether the active user may read or change records of the model through
   * the generic record API (api/record/*).
   *
   * The user must have access to the app of the model. Apps listed in the configuration
   * 'recordApi/relatedApps' extend the access: e.g. ['Hubleto\App\Community\Customers' => ['Hubleto\App\Community\Contacts']]
   * means that a user with access to Customers may also work with the models of Contacts
   * (e.g. contacts shown in the customer's form). Which records are available is decided
   * afterwards by the model's getPermissions() and by the record manager's read query.
   *
   * @param string $modelClass The model as given in the request (before dependency injection).
   */
  public function isModelPermittedForActiveUser(string $modelClass): bool
  {
    if ($this->isActiveUserAdministrator()) return true;

    $modelAppNamespace = $this->getAppNamespaceOfModel($modelClass);
    if ($modelAppNamespace === '') return false;

    $modelApp = $this->appManager()->getApp($modelAppNamespace);
    if ($modelApp === null) return false;
    if ($this->isAppPermittedForActiveUser($modelApp)) return true;

    $relatedApps = $this->config()->getAsArray('recordApi/relatedApps');
    foreach ($relatedApps as $appNamespace => $relatedAppNamespaces) {
      if (!is_array($relatedAppNamespaces)) continue;
      $relatedAppNamespaces = array_map(fn($ns) => trim(str_replace('/', '\\', (string) $ns), '\\'), $relatedAppNamespaces);
      if (!in_array($modelAppNamespace, $relatedAppNamespaces, true)) continue;

      $app = $this->appManager()->getApp((string) $appNamespace);
      if ($app !== null && $this->isAppPermittedForActiveUser($app)) return true;
    }

    return false;
  }

  /**
   * Throws NotEnoughPermissionsException if the active user may not work with the model
   * through the generic record API.
   */
  public function checkModelPermittedForActiveUser(string $modelClass): void
  {
    if (!$this->isModelPermittedForActiveUser($modelClass)) {
      throw new Exceptions\NotEnoughPermissionsException(
        $this->translate("You don't have permissions to access the records of this module.")
      );
    }
  }
}
