<?php
if (!defined('DATALIFEENGINE')) die('Access denied');
require_once dirname(__DIR__).'/router.php';
use YandexMaps\{Response,MapTheme,MapSettings,MapRenderer};
if ((int)($member_id['user_group']??0)!==1) Response::send(false,'Доступ запрещён',null,403);
if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || empty($dle_login_hash) || !is_string($_POST['dle_hash']??null) || !hash_equals((string)$dle_login_hash,$_POST['dle_hash'])) Response::send(false,'Ошибка проверки запроса',null,403);
$action=$_POST['action']??''; $input=$_POST; $theme=new MapTheme(); $config=new MapSettings();
function ymMask(array $row): array { if(isset($row['api_key'])) $row['api_key_mask']='••••••••'.substr($row['api_key'],-4); unset($row['api_key']); return $row; }
function ymState($theme,$config): array {return ['themes'=>$theme->all(),'configs'=>array_map('ymMask',$config->all())];}
class YmValidation extends RuntimeException { public array $errors; public function __construct(array $errors){parent::__construct('Validation');$this->errors=$errors;} }

try {
 if($action==='state') Response::send(true,'',ymState($theme,$config));
 if($action==='template-list') { $out=[]; $root=ROOT_DIR.MapRenderer::WEB.'theme'; foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $f) if($f->isFile()&&$f->getExtension()==='tpl') $out[]=substr($f->getPathname(),strlen(ROOT_DIR)); Response::send(true,'',$out); }
 if($action==='preview-get') {
  $t=$theme->getById((int)($input['theme_id']??0)); $c=$config->getById((int)($input['config_id']??0));
  if(!$t||!$c) throw new InvalidArgumentException('Выберите тему и конфигурацию');
  Response::send(true,'Предпросмотр обновлён',(new MapRenderer())->payload(require dirname(__DIR__).'/data/preview.php',$t,$c));
 }
 if(!is_string($action)||!preg_match('/^(theme|config)-(get|save|delete|default|toggle|copy)$/D',$action,$m)) Response::send(false,'Неизвестная операция',null,404);
 $isTheme=$m[1]==='theme'; $model=$isTheme?$theme:$config; $op=$m[2]; $id=(int)($input['id']??0);
 if($op==='get') { $row=$model->getById($id); if(!$row) throw new InvalidArgumentException('Запись не найдена'); Response::send(true,'',$row); }
 $message=$model->transaction(function() use($model,$isTheme,$op,$id,$input){
  $row=$id?$model->getById($id):null; if(($id||$op!=='save')&&!$row) throw new InvalidArgumentException('Запись не найдена');
  if($op==='delete') {if((int)$row['is_default']) throw new InvalidArgumentException('Сначала назначьте другую запись по умолчанию'); $model->delete($id); return 'Запись удалена';}
  if($op==='default'){if(!$isTheme&&!(int)$row['enabled']) throw new InvalidArgumentException('Конфигурация отключена'); $model->clearDefault(); $model->update($id,['is_default'=>1]); return 'Запись назначена по умолчанию';}
  if($op==='toggle'&&!$isTheme){if((int)$row['is_default']) throw new InvalidArgumentException('Нельзя отключить конфигурацию по умолчанию'); $model->update($id,['enabled'=>1-(int)$row['enabled']]); return 'Статус изменён';}
  if($op==='copy'&&!$isTheme){$code=substr($row['code'],0,80).'-copy-'.bin2hex(random_bytes(4)); $model->add(['name'=>mb_substr($row['name'],0,235).' (копия)','code'=>$code,'api_key'=>$row['api_key'],'description'=>$row['description'],'enabled'=>1,'is_default'=>0]); return 'Конфигурация скопирована';}
  if($op!=='save') throw new InvalidArgumentException('Операция недоступна');
  $fields=$isTheme?['name','code','path_marker_theme','path_balloon_theme','description']:['name','code','api_key','description']; $d=[];
  foreach($fields as $f){if(!is_string($input[$f]??'')) throw new InvalidArgumentException('Некорректное поле'); $d[$f]=trim($input[$f]??'');}
  $errors=[]; foreach($fields as $f) if($f!=='description'&&$d[$f]==='') $errors[$f]='Обязательное поле';
  if(!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$d['code'])) $errors['code']='Латиница, цифры, дефис или подчёркивание';
  $existing=$model->findCode($d['code']); if($existing&&(int)$existing['id']!==$id) $errors['code']='Код уже используется';
  foreach($fields as $f) if(mb_strlen($d[$f])>($f==='description'?5000:(strpos($f,'path_')===0?500:255))) $errors[$f]='Слишком длинное значение';
  if($isTheme) foreach(['path_marker_theme','path_balloon_theme'] as $f) try{MapRenderer::template($d[$f]);}catch(Throwable $x){$errors[$f]='Выберите существующий TPL в каталоге theme';}
  if($errors) throw new YmValidation($errors);
  $d['is_default']=($input['is_default']??'0')==='1'||!$model->getDefault()||($row&&(int)$row['is_default'])?1:0;
  if(!$isTheme) $d['enabled']=$row?(int)$row['enabled']:1;
  if($d['is_default']) {if(!$isTheme&&!$d['enabled']) throw new InvalidArgumentException('Сначала активируйте конфигурацию'); $model->clearDefault();}
  if($id) $model->update($id,$d); else $model->add($d);
  return $id?'Изменения сохранены':'Запись добавлена';
 });
 Response::send(true,$message,ymState($theme,$config));
} catch(YmValidation $x){Response::send(false,'Проверьте поля',null,422,$x->errors);} catch(InvalidArgumentException $x){Response::send(false,$x->getMessage(),null,400);} catch(Throwable $x){error_log('YandexMaps: '.$x->getMessage()); Response::send(false,'Ошибка выполнения операции',null,500);}
