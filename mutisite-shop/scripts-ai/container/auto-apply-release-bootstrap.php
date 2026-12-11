<?php
/** Release helpers are CLI-only and may run while web requests see maintenance mode. */
if (PHP_SAPI !== 'cli') { throw new RuntimeException('CLI only.'); }
$GLOBALS['wp_filter']['enable_maintenance_mode'][10][] = ['function'=>static fn()=>false,'accepted_args'=>1];
require_once '/var/www/html/wp-load.php';
