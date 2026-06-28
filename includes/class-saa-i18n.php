<?php
if(!defined('ABSPATH'))exit;
final class SAA_I18n{
  public function load():void{
    load_plugin_textdomain('smart-ai-assistant',false,dirname(SAA_BASENAME).'/languages/');
  }
}
