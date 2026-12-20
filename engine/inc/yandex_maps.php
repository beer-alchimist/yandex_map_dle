<?php
if (!defined('DATALIFEENGINE')) die('Access denied');
if ((int)($member_id['user_group']??0)!==1) die('Access denied');
echoheader('Я.Карты','Управление картами, темами и конфигурациями');
require ENGINE_DIR.'/modules/yandex_maps/admin/render.php';
echofooter();
