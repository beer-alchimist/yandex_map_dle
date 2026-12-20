<?php
namespace YandexMaps;
require_once __DIR__.'/Base.php';
class MapSettings extends MapBase {
 protected $allowedFields = ['name', 'code', 'api_key', 'description', 'enabled', 'is_default'];
 protected function tableSuffix(): string { return 'ymaps_settings'; }
}
