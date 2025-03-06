<?php

// KzFileモジュールロード＆初期化
require_once __DIR__.'/KzFile.class.php';
$kz_file = new \Kz\Webcomponent\KzFile(@$_REQUEST['config']);

// タイムゾーンが未設定なら東京に。
if('UTC'===date_default_timezone_get()) date_default_timezone_set('Asia/Tokyo');

// POSTリクエストのサイズをチェック
$postMaxSize = ini_get('post_max_size');
if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > \Kz\WebComponent\KzFile::convert_to_bytes($postMaxSize)) {
	header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    'result' => 'failed',
    'error'  => [
      'en' => "Error: POST data size exceeds the limit ({$postMaxSize}).",
      'ja' => "エラー: POSTデータの合計サイズが制限（{$postMaxSize}）を超えています。",
    ],
  ]);
  exit;
}

// アップロードファイルを /tmp に一時保存
if(@$_FILES['transfile']) {
	$data = $kz_file->uploadFile($_FILES['transfile']);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($data);
	exit;
}

// 一時ファイル出力
if(@$_GET['temped']) {
	$kz_file->outPutTempedFile($_GET['temped']);
	exit;
}

// 一時ファイル削除
if('DELETE'===$_SERVER['REQUEST_METHOD']) {
	$data = json_decode(file_get_contents('php://input'), true); // JSONデータで流れてくる
	$deleted = $kz_file->deleteTempedFile($data['temped_files']);
	header('Content-Type: application/json; charset=utf-8');
	echo '{"deleted":'.$deleted.'}';
	exit;
}
