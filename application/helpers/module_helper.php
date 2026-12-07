<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Read a module manifest once per request. Invalid or unavailable manifests
 * return false; callers that require a module decide how to report errors.
 *
 * @param String $moduleName
 * @return Array|false
 */
function getModuleManifest($moduleName)
{
    static $manifests = [];

    if (!is_string($moduleName) || !preg_match('/\A[a-zA-Z0-9_][a-zA-Z0-9_-]*\z/D', $moduleName)) {
        return false;
    }

    if (!array_key_exists($moduleName, $manifests)) {
        $manifests[$moduleName] = false;
        $path = APPPATH . "modules/" . $moduleName . "/manifest.json";

        if (is_file($path) && is_readable($path)) {
            // A file can become unreadable between the check and the read.
            $contents = @file_get_contents($path);
            if ($contents !== false) {
                $manifest = json_decode($contents);
                if (json_last_error() === JSON_ERROR_NONE && is_object($manifest)) {
                    $manifests[$moduleName] = json_decode($contents, true);
                }
            }
        }
    }

    return $manifests[$moduleName];
}

/** Determine whether a module has a readable, valid JSON object manifest. */
function isModuleInstalled($moduleName)
{
    return getModuleManifest($moduleName) !== false;
}

/** Missing enabled flags default to disabled, as in the native module manager. */
function isModuleEnabled($moduleName)
{
    $manifest = getModuleManifest($moduleName);

    return $manifest !== false && !empty($manifest['enabled']);
}
