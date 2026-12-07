<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Check if a user has permission to do a certain task
 *
 * @param  String $permissionName
 * @param  String $moduleName
 * @param  Int $userId
 * @return Boolean
 */
function hasPermission($permissionName, $moduleName = false, $userId = false)
{
    static $CI;

    if (!$CI) {
        $CI = &get_instance();
    }

    return $CI->acl->hasPermission($permissionName, $moduleName, $userId);
}

/**
 * Check if a user has permission to see a menu link
 *
 * @param  String $permissionName
 * @param  String $moduleName
 * @return Boolean
 */
function hasViewPermission($permissionName, $moduleName)
{
    static $CI;

    if (!$CI) {
        $CI = &get_instance();
    }

    return $CI->acl->hasViewPermission($permissionName, $moduleName);
}

/**
 * Check if a user has permission to do a certain task
 *
 * @param  String $permissionName
 * @param  String $moduleName
 * @return Boolean
 */
function requirePermission($permissionName, $moduleName = false)
{
    static $CI;

    if (!$CI) {
        $CI = &get_instance();
    }

    return $CI->acl->requirePermission($permissionName, $moduleName);
}

/**
 * Check an optional module's permission without invoking ACL for unavailable
 * modules or undefined/malformed permission definitions. ACL still decides
 * authorization, including user/group overrides of the manifest default.
 */
function hasModulePermission($permissionName, $moduleName, $userId = false)
{
    if (!isModuleEnabled($moduleName) || !is_string($permissionName)) {
        return false;
    }

    $manifest = getModuleManifest($moduleName);
    if (!isset($manifest['permissions']) || !is_array($manifest['permissions'])) {
        return false;
    }

    $permission = $manifest['permissions'][$permissionName] ?? null;
    if (!is_array($permission) || !array_key_exists('default', $permission) || !is_bool($permission['default'])) {
        return false;
    }

    return hasPermission($permissionName, $moduleName, $userId);
}
