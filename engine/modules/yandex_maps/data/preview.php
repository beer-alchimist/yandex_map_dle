<?php
if (!defined('DATALIFEENGINE')) die('Access denied');
$points=[]; $names=['Офис','Магазин','Аптека','Кафе','Сервис','Пункт выдачи','Центр услуг','Выставка']; $colors=['#1554f5','#ef4444','#16a34a','#f59e0b','#9333ea','#0891b2','#db2777','#475569'];
foreach($names as $i=>$name) $points[]=['latitude'=>55.75+sin($i*0.8)*0.018,'longitude'=>37.61+cos($i*0.8)*0.035,'title'=>'Тестовый объект '.($i+1),'type_name'=>$name,'logo'=>'/public/js/yandex_maps/theme/default/assets/icons/demo-'.($i+1).'.svg','symbol'=>strval($i+1),'color'=>$colors[$i],'address'=>'Демонстрационный адрес '.($i+1),'phones'=>'+7 (000) 000-00-00','working_hours'=>'09:00–18:00','url'=>'#'];
return $points;
