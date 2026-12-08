<?php

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');
defined('CI_DEBUG') || define('CI_DEBUG', false);
