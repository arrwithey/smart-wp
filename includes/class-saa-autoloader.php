<?php
if(!defined('ABSPATH'))exit;
final class SAA_Autoloader{
  public static function register():void{
    spl_autoload_register([self::class,'load']);
  }
  private static function load(string $class_name):void{
    if(strpos($class_name,'SAA_')!==0)return;
    $file='class-'.strtolower(str_replace('_','-',$class_name)).'.php';
    $dirs=[SAA_PATH.'includes/',SAA_PATH.'classes/',SAA_PATH.'admin/',SAA_PATH.'public/'];
    foreach($dirs as $dir){
      $path=$dir.$file;
      if(file_exists($path)){require_once $path;return;}
    }
  }
}
