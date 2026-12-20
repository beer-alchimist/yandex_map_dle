<?php
namespace YandexMaps;
if (!defined('DATALIFEENGINE')) die('Access denied');
class Response {
 public static function send(bool $status,string $message,$data=null,int $http=200,array $errors=[]): void {
  http_response_code($http); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, private');
  echo json_encode(['status'=>$status,'message'=>$message,'data'=>$data,'errors'=>(object)$errors],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit;
 }
}
