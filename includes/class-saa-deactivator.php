<?php
if(!defined('ABSPATH'))exit;
final class SAA_Deactivator{
  public static function deactivate():void{
    wp_clear_scheduled_hook('saa_refresh_rag_index');
    flush_rewrite_rules();
  }
}
