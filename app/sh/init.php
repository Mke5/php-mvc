<?php

/**
 * CLI bootstrap: the same configuration and autoloader as the web app, plus
 * the Sh command line tool.
 */

defined('BASE_PATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/Sh.php';
