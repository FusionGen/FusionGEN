<?php

declare(strict_types=1);

// Render fixtures already create randomized directories below the system temp root.
// Match the production renderer's containment guard without using the live cache.
if (!defined('WRITEPATH')) {
    define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
}
