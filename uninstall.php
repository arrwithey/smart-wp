<?php
if(!defined('WP_UNINSTALL_PLUGIN'))exit;
global $wpdb;
$tables=['chunks','conversations','messages','direct_answers','logs','analytics'];
foreach($tables as $t){$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}saa_{$t}");}
delete_option('saa_settings');
delete_option('saa_schema_version');
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_saa_%' OR option_name LIKE '_transient_timeout_saa_%'");
