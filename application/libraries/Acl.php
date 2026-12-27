<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * @package FusionGen
 * @author  Jesper Lindström
 * @author  Xavier Geerinck
 * @author  Elliott Robbins
 * @author  Err0r
 * @link    http://fusiongen.net
 */

class Acl
{
    private $CI;
    private $modules;
    private $manifestErrors = [];

    public function __construct()
    {
        $this->modules = [];
        $this->CI = &get_instance();
    }

    /**
     * Require the user to have a specific permission
     *
     * @param String $permissionName
     * @param String $moduleName
     */
    public function requirePermission($permissionName, $moduleName = false)
    {
        if (!$this->hasPermission($permissionName, $moduleName)) {
            $this->CI->template->showError(lang("permission_denied", "error"));
        }
    }

    /**
     * Check if the user has a specific permission to view a certain item
     *
     * @param  String $permissionName
     * @param  String $moduleName
     * @return Boolean
     */
    public function hasViewPermission($permissionName, $moduleName)
    {
        $userId = false;

        if ($this->CI->user->isOnline()) {
            $userId = $this->CI->user->getId();
        }

        // View permissions use database-only resolution because
        // virtual modules (--PAGE--, --SIDEBOX--, --MENU--)
        // do not have filesystem manifests.
        if ($userId) {
            return $this->CI->acl_model->hasPermission(
                $userId,
                $permissionName,
                $moduleName,
                true
            );
        }

        // Preserve guest resolution when no valid user ID exists.
        return $this->CI->acl_model->hasPermissionGuest(
            $permissionName,
            $moduleName,
            true
        );
    }

    /**
     * Check if the user has a specific permission
     *
     * @param  String $permissionName
     * @param  String $moduleName
     * @param  Int $userId
     * @return Boolean
     */
    public function hasPermission($permissionName, $moduleName = false, $userId = false)
    {
        if (!$moduleName) {
            $moduleName = $this->CI->template->module_name;
        }

        // Unavailable modules cannot grant permissions.
        if (!$this->loadManifest($moduleName, false)) {
            return false;
        }

        if (!$this->modules[$moduleName]['enabled']) {
            return false;
        }

        // Distinguish undefined permissions from malformed declarations.
        if (!array_key_exists($permissionName, $this->modules[$moduleName]['permissions'])) {
            log_message('error', "Undefined permission " . $permissionName . " in module " . $moduleName);
            return false;
        }

        $permission = $this->findPermission($permissionName, $moduleName);

        if (!is_array($permission)) {
            log_message('error', "Invalid permission declaration for " . $permissionName . " in module " . $moduleName);
            return false;
        }

        if (!is_bool($permission['default'] ?? null)) {
            log_message('error', "Missing or invalid permission default for " . $permissionName . " in module " . $moduleName);
            return false;
        }

        if (!$userId && $this->CI->user->isOnline()) {
            $userId = $this->CI->user->getId();
        }

        if ($userId) {
            $userPermission = $this->CI->acl_model->hasPermission(
                $userId,
                $permissionName,
                $moduleName
            );
        } else {
            $userPermission = $this->CI->acl_model->hasPermissionGuest(
                $permissionName,
                $moduleName
            );
        }

        return $userPermission !== null
            ? $userPermission
            : $permission['default'];
    }

    /**
     * Get the permission information
     *
     * @param  String $permissionName
     * @param  String $moduleName
     * @return Array
     */
    public function getPermission($permissionName, $moduleName)
    {
        if (!$this->loadManifest($moduleName)) {
            return false;
        }

        if (array_key_exists($permissionName, $this->modules[$moduleName]['permissions'])) {
            return $this->findPermission($permissionName, $moduleName);
        }

        show_error("The permission <b>" . $permissionName . "</b> does not exist in <b>" . $moduleName . "</b>");
    }

    /**
     * Find a permission declaration in a loaded manifest.
     */
    private function findPermission($permissionName, $moduleName)
    {
        return $this->modules[$moduleName]['permissions'][$permissionName] ?? null;
    }

    /**
     * Get the role
     *
     * @param  String $roleName
     * @param  String $moduleName
     * @return Array
     */
    public function getManifestRole($roleName, $moduleName)
    {
        if (!$this->loadManifest($moduleName)) {
            return false;
        }

        // Make sure the role exists
        if (array_key_exists($roleName, $this->modules[$moduleName]['roles'])) {
            return $this->modules[$moduleName]['roles'][$roleName];
        } else {
            return false;
        }
    }

    /**
     * Load the manifest
     *
     * @param String $moduleName
     * @param Boolean $strict Show an error when the manifest cannot be loaded
     * @return Boolean
     */
    private function loadManifest($moduleName, $strict = true)
    {
        // Module identifiers must not contain filesystem path components.
        if (!is_string($moduleName)
            || !preg_match('/\\A[a-zA-Z0-9_-]+\\z/', $moduleName)) {
            $message = "Invalid module identifier";
            log_message('error', $message);

            if ($strict) {
                show_error($message);
            }

            return false;
        }

        // Reuse successfully loaded manifests.
        if (array_key_exists($moduleName, $this->modules)) {
            return true;
        }

        // Preserve strict error handling for previously failed loads.
        if (isset($this->manifestErrors[$moduleName])) {
            if ($strict) {
                show_error(html_escape($this->manifestErrors[$moduleName]));
            }

            return false;
        }

        $file = APPPATH . "modules/" . $moduleName . "/manifest.json";

        if (!is_file($file) || !is_readable($file)) {
            return $this->manifestError(
                $moduleName,
                "Missing or unreadable module manifest: " . $moduleName,
                $strict
            );
        }

        // The file may become unavailable after the readability check.
        $contents = @file_get_contents($file);

        if ($contents === false) {
            return $this->manifestError(
                $moduleName,
                "Unable to read module manifest: " . $moduleName,
                $strict
            );
        }

        $manifest = json_decode($contents, true);

        if (!is_array($manifest)) {
            return $this->manifestError(
                $moduleName,
                "Invalid module manifest: " . $moduleName,
                $strict
            );
        }

        // Normalize optional declarations before validation.
        $permissions = $manifest['permissions'] ?? [];
        $roles = $manifest['roles'] ?? [];

        if (!is_bool($manifest['enabled'] ?? null)
            || !is_array($permissions)
            || !is_array($roles)) {
            return $this->manifestError(
                $moduleName,
                "Invalid module manifest: " . $moduleName,
                $strict
            );
        }

        $this->modules[$moduleName] = [
            'enabled' => $manifest['enabled'],
            'permissions' => $permissions,
            'roles' => $roles
        ];

        return true;
    }

    /**
     * Cache manifest failures for the lifetime of this ACL instance.
     */
    private function manifestError($moduleName, $message, $strict)
    {
        $this->manifestErrors[$moduleName] = $message;

        log_message('error', $message);

        if ($strict) {
            show_error(html_escape($message));
        }

        return false;
    }
}
