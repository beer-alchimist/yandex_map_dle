<?php
if (!defined('DATALIFEENGINE')) die('Access denied');
foreach (['MapTheme','MapSettings','Response','MapRenderer'] as $class) require_once __DIR__.'/classes/'.$class.'.php';
