<?php
/** Plugin Name: GV Staging — Protezione ambiente */
if (!defined('ABSPATH') || !defined('GVS_STAGE') || !GVS_STAGE) exit;
add_filter('pre_wp_mail',static function(){return false;},PHP_INT_MAX);
add_filter('pre_http_request',static function(){return new WP_Error('gvs_outbound_blocked','Richiesta HTTP bloccata nell’ambiente di staging GV.');},PHP_INT_MAX);
add_filter('wp_robots',static function($robots){return ['noindex'=>true,'nofollow'=>true,'noarchive'=>true];},PHP_INT_MAX);
add_filter('pre_option_blog_public',static function(){return '0';});
add_action('send_headers',static function(){header('X-Robots-Tag: noindex, nofollow, noarchive',true);header('Cache-Control: private, no-store',true);});
add_filter('xmlrpc_enabled','__return_false');
add_action('admin_bar_menu',static function($bar){$bar->add_node(['id'=>'gv-stage-indicator','title'=>'⚠ STAGING — NON PRODUZIONE','href'=>false]);},1);
$gvs_style=static function(){echo '<style>#wpadminbar{background:#9a3412!important}#wp-admin-bar-gv-stage-indicator .ab-item{font-weight:bold!important;color:#fff!important}</style>';};
add_action('admin_head',$gvs_style);add_action('wp_head',$gvs_style);
add_action('admin_notices',static function(){echo '<div class="notice notice-warning"><p><strong>GV Staging:</strong> ambiente di test. WP-Cron, wp_mail e API HTTP WordPress bloccati. Verificare gateway, webhook e integrazioni prima di attivare i plugin.</p></div>';});
