<?php
namespace YandexMaps;
require_once __DIR__.'/Base.php';
class MapTheme extends MapBase {
 protected $allowedFields = ['name', 'code', 'path_marker_theme', 'path_balloon_theme', 'description', 'is_default'];
 protected function tableSuffix(): string { return 'ymaps_theme'; }
}
