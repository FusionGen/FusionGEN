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
    private $runtimeCache;

    public function __construct()
    {
        $this->modules = [];
        $this->runtimeCache = [];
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

        // Asked the question before? Grab the last answer
        if (array_key_exists($moduleName, $this->runtimeCache) && array_key_exists($permissionName, $this->runtimeCache[$moduleName]) && array_key_exists($userId, $this->runtimeCache[$moduleName][$permissionName])) {
            return $this->runtimeCache[$moduleName][$permissionName][$userId];
        } else {
            // Get permission for a specific user
            if ($userId) {
                $result = $this->CI->acl_model->hasPermission($userId, $permissionName, $moduleName, true);
            }

            // Get permission for the guest group
            else {
                $result = $this->CI->acl_model->hasPermissionGuest($permissionName, $moduleName, true);
            }

            return $result;
        }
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
        // Default to the current module
        if (!$moduleName) {
            $moduleName = $this->CI->template->module_name;
        }

        // Unavailable modules cannot grant permissions.
        if (!array_key_exists($moduleName, $this->modules)) {
            if (!$this->loadManifest($moduleName, false)) {
                return false;
            }
        }

        if (!$this->modules[$moduleName]['enabled']) {
            return false;
        }

        $permission = $this->modules[$moduleName]['permissions'][$permissionName] ?? null;

        if (!is_array($permission) || !is_bool($permission['default'] ?? null)) {
            log_message('error', "Invalid permission " . $permissionName . " in module " . $moduleName);
            return false;
        }

        if (!$userId && $this->CI->user->isOnline()) {
            $userId = $this->CI->user->getId();
        }

        // Asked the question before? Grab the last answer
        if (array_key_exists($moduleName, $this->runtimeCache) && array_key_exists($permissionName, $this->runtimeCache[$moduleName]) && array_key_exists($userId, $this->runtimeCache[$moduleName][$permissionName])) {
            return $this->runtimeCache[$moduleName][$permissionName][$userId];
        } else {
            // Assign the default value
            $result = $permission['default'];

            // Get permission for a specific user
            if ($userId) {
                $userPermission = $this->CI->acl_model->hasPermission($userId, $permissionName, $moduleName);
            }

            // Get permission for the guest group
            else {
                $userPermission = $this->CI->acl_model->hasPermissionGuest($permissionName, $moduleName);
            }

            // Only override the default value if the user has the permission assigned
            if ($userPermission !== null) {
                $result = $userPermission;
            }

            return $result;
        }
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
        if (!array_key_exists($moduleName, $this->modules)) {
            $this->loadManifest($moduleName);
        }

        // Make sure the permission exists
        if (array_key_exists($permissionName, $this->modules[$moduleName]['permissions'])) {
            return $this->modules[$moduleName]['permissions'][$permissionName];
        } else {
            show_error("The permission <b>" . $permissionName . "</b> does not exist in <b>" . $moduleName . "</b>");
        }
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
        if (!array_key_exists($moduleName, $this->modules)) {
            $this->loadManifest($moduleName);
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
        $file = APPPATH . "modules/" . $moduleName . "/manifest.json";

        if (!is_file($file) || !is_readable($file)) {
            if ($strict) {
                show_error("Missing or unreadable module manifest: " . html_escape($moduleName));
            }

            return false;
        }

        $contents = @file_get_contents($file);
        $manifest = $contents !== false ? json_decode($contents, true) : null;

        if (!is_array($manifest)
            || !is_bool($manifest['enabled'] ?? null)
            || !is_array($manifest['permissions'] ?? [])
            || !is_array($manifest['roles'] ?? [])) {
            $message = "Invalid module manifest: " . $moduleName;

            log_message('error', $message);

            if ($strict) {
                show_error(html_escape($message));
            }

            return false;
        }

        $this->modules[$moduleName] = [
            'enabled' => $manifest['enabled'],
            'permissions' => $manifest['permissions'] ?? [],
            'roles' => $manifest['roles'] ?? []
        ];

        return true;
    }
}
