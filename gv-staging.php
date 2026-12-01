<?php
/**
 * Plugin Name: GV Staging
 * Plugin URI: https://www.gabrieleviola.it/
 * Description: Clona WordPress in un ambiente di staging protetto, con file e tabelle separate, operazioni a blocchi e protezioni anti-effetti collaterali.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Gabriele Viola
 * Author URI: https://www.gabrieleviola.it/
 * License: GPL-2.0-or-later
 * Text Domain: gv-staging
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/class-replace.php';
require_once __DIR__.'/includes/class-engine.php';
if (is_admin()) require_once __DIR__.'/includes/class-admin.php';
