<?php
namespace YandexMaps;
require_once __DIR__.'/MapTheme.php'; require_once __DIR__.'/MapSettings.php';
class MapRenderer {
 const WEB='/public/js/yandex_maps/';
 public static function template(string $path): string {
  $root=realpath(ROOT_DIR.self::WEB.'theme');
  $file=realpath(ROOT_DIR.'/'.ltrim($path,'/'));
  if (!$root || !$file || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !is_file($file) || strtolower(pathinfo($file,PATHINFO_EXTENSION))!=='tpl') throw new \InvalidArgumentException('Недопустимый путь к TPL');
  return $file;
 }
 public static function esc($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 private static function fill(string $tpl,array $p): string {
  return preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',static function($m) use($p){
   $v=$p[$m[1]]??''; if(!is_scalar($v)) return '';
   if(in_array($m[1],['url','logo'],true) && !(($v==='#' || (str_starts_with((string)$v,'/') && !str_starts_with((string)$v,'//')) || (str_starts_with((string)$v,'https://') && filter_var($v,FILTER_VALIDATE_URL))) && !str_contains((string)$v,chr(92)) && !preg_match('/[\x00-\x20]/',(string)$v))) $v='';
   if($m[1]==='color'&&!preg_match('/^#[0-9a-f]{6}$/i',(string)$v)) $v='#1554f5';
   return self::esc($v);
  },$tpl);
 }
 public function payload(array $points,?array $theme=null,?array $config=null,array $options=[]): array {
  $theme=$theme??(new MapTheme())->getDefault(); $config=$config??(new MapSettings())->getDefault();
  if(!$theme||!$config||!(int)$config['enabled']) throw new \InvalidArgumentException('Нет темы или активной конфигурации API');
  $marker=file_get_contents(self::template($theme['path_marker_theme'])); $balloon=file_get_contents(self::template($theme['path_balloon_theme']));
  $assets=[]; foreach (['path_marker_theme','path_balloon_theme'] as $field) {
   $dir=dirname(dirname(self::template($theme[$field]))); foreach (glob($dir.'/assets/css/*.css')?:[] as $f) { $assets[]=substr($f,strlen(ROOT_DIR)); }
  }
  $out=[]; foreach($points as $point){
   $lat=$point['latitude']??null; $lon=$point['longitude']??null;
   if(!is_numeric($lat)||!is_numeric($lon)||abs((float)$lat)>90||abs((float)$lon)>180) continue;
   $out[]=['coordinates'=>[(float)$lat,(float)$lon],'marker'=>self::fill($marker,$point),'balloon'=>self::fill($balloon,$point)];
  }
  return ['key'=>$config['api_key'],'theme'=>$theme['name'],'config'=>$config['name'],'assets'=>array_values(array_unique($assets)),'points'=>$out,'options'=>['center'=>$options['center']??[55.75,37.61],'zoom'=>max(1,min(19,(int)($options['zoom']??12)))]];
 }
 public function renderDefault(array $points,array $options=[]): string {
  $payload=$this->payload($points,null,null,$options); $json=json_encode($payload,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);
  return '<link rel="stylesheet" href="'.self::WEB.'frontend/css/map.css"><div class="ym-client-map" data-ym-map="'.self::esc($json).'"></div><script type="module" src="'.self::WEB.'frontend/js/map.js"></script>';
 }
}
