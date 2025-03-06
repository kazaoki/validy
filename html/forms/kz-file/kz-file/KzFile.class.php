<?php

namespace Kz\WebComponent;

// セッション開始
@session_start();

// ロケール設定（basename()で必須なため）
setlocale(LC_ALL, 'en_US.UTF-8'); // for basename()

class KzFile
{
	/**
	 * プロパティ
	 * -------------------------------------------------------------------------------------------------
	 */
	public $config;
	public $temp_dir;
	public $UPLOAD_ERROR_MESSAGES;

	/**
	 * コンストラクタ
	 * -------------------------------------------------------------------------------------------------
	 */
	// public function __construct(string|null $config_id='')
	public function __construct($config_id='')
	{
		// 設定ロード（ex. ap="/libs/kz-file/ap.php?config=photo"
		$config_id = preg_replace('/[^A-Z0-9]/i', '', (string)$config_id); // 設定IDは半角英数字のみ許可
		$config_file = __DIR__.'/config'.($config_id ? '-'.$config_id : '').'.php';
		if(is_file($config_file)) $config = require $config_file;

		// 一時保存ディレクトリの作成
		$temp_dir = sys_get_temp_dir().'/'.(@$config['temp_under_dir'] ? $config['temp_under_dir'] : 'kz-file');
		if(!file_exists($temp_dir)) @mkdir($temp_dir);

		// プロパティにセット
		$this->config = $config;
		$this->temp_dir = $temp_dir;

		// アップロード時のエラーメッセージを定義
		$this->UPLOAD_ERROR_MESSAGES = [
			'0' => ['en' => '[PHP] File upload was successful.',                                                      'ja' => '[PHP] ファイルアップロードは成功しました。'],
			'1' => ['en' => '[PHP] Capacity limit exceeded. (upload_max_filesize='.ini_get('upload_max_filesize').')','ja' => '[PHP] 容量制限を超えました。（upload_max_filesize='.ini_get('upload_max_filesize').'）'],
			'2' => ['en' => '[PHP] The file size limit has been exceeded. (Over MAX_FILE_SIZE in HTML form settings)','ja' => '[PHP] 容量制限を超えました。（HTMLフォーム設定の MAX_FILE_SIZE オーバー）'],
			'3' => ['en' => '[PHP] Only a part of the file has been uploaded.',                                       'ja' => '[PHP] 一部のみしかアップロードされていません。'],
			'4' => ['en' => '[PHP] The file was not uploaded.',                                                       'ja' => '[PHP] ファイルはアップロードされませんでした。'],
			'5' => ['en' => '[PHP] No temporary folder.',                                                             'ja' => '[PHP] テンポラリフォルダがありません。'],
			'6' => ['en' => '[PHP] Write to disk failed.',                                                            'ja' => '[PHP] ディスクへの書き込みに失敗しました。'],
			'7' => ['en' => '[PHP] PHP extension aborted file upload.',                                               'ja' => '[PHP] PHP の拡張モジュールがファイルのアップロードを中止しました。'],
			// CUSTOM ADD
			'NO_DATA_RECEIVED'      => ['en' => '[PHP] Correct data could not be received.',                                              'ja' => '[PHP] 正しいデータが受信できませんでした。'],
		];
	}

	/**
	 * アップロードファイルを /tmp に一時保存
	 * -------------------------------------------------------------------------------------------------
	 */
	public function uploadFile()
	{
		// 返却値用意
		$data = ['result' => 'success']; // 後でエラーになったら failed に書き換え

		// 全てのアップロードを処理
		if($_FILES['transfile']) {
			if(@$_FILES['transfile']['error']) {
				$data['result'] = 'failed';
				$data['file'] = $_FILES['transfile'];
				$data['error'] = @$this->UPLOAD_ERROR_MESSAGES[$_FILES['transfile']['error']];
			} else {
				unset($upload);
				$file_temp_path = tempnam($this->temp_dir, $this->_get_prefix()); // 一時ファイル名を用意
				$upload = $_FILES['transfile'];
				$upload['ext'] = pathinfo($upload['name'], PATHINFO_EXTENSION);
				$upload['temped_name'] = basename(preg_replace('/^.+\-/', '', $file_temp_path));
				if(move_uploaded_file($_FILES['transfile']['tmp_name'], $file_temp_path)) {
					// 画像のときの追加処理
					if(
						(function_exists('exif_imagetype') && @exif_imagetype($file_temp_path)) ||
						(!function_exists('exif_imagetype') && preg_match('/jpe?g|gif|png|webp/i', $upload['ext']))
					) {
						// リサイズ指定があれば実行
						if(@$this->config['max_width'] && @$this->config['max_height']) {
							$this->_resize($file_temp_path, $this->config['max_width'], $this->config['max_height']);
							// 変更後のファイルサイズ（変更があれば）
							$new_size = filesize($file_temp_path);
							if($new_size!==$upload['size']) {
								$upload['before_size'] = $upload['size'];
								$upload['size'] = $new_size;
							}
						}
						// 縦横サイズ取得
						list($width, $height) = @getimagesize($file_temp_path);
						if($width) {
							$upload['width'] = $width;
							$upload['height'] = $height;
							$upload['aspect'] = $height / $width;
						}
					}
				} else {
					$data['result'] = 'failed';
				}
				$data['file'] = $upload;
			}
		} else {
			$data['error'] = $this->UPLOAD_ERROR_MESSAGES['NO_DATA_RECEIVED'];
		}

		// sleep(rand(1,2));

		// タイムスタンプセット
		$data['timestamp'] = date('Y-m-d H:i:s');

		return $data;
	}

	/**
	 * 一時ファイル削除
	 * -------------------------------------------------------------------------------------------------
	 */
	public function deleteTempedFile($temped_files)
	{
		$deleted = 0;
		foreach($temped_files as $temped) {
			$temped_file = $this->temp_dir.'/'.session_id().'-'.$temped;
			if($temped_file && is_file($temped_file)) {
				$deleted += unlink($temped_file);
			} else if (defined('PHP_WINDOWS_VERSION_MAJOR')){ // Windows環境の場合、セッションID+’-’のプリフィクスが先頭3文字しか付かないので、そのまま削除
				$temped_file = $this->temp_dir.'/'.$temped;
				$deleted += unlink($temped_file);
			}
		}
		return $deleted;
	}

	/**
	 * 一時ファイル出力
	 * -------------------------------------------------------------------------------------------------
	 */
	public function outPutTempedFile($temped_file)
	{

		// 実際の一時ファイルパスにする
		$ext = pathinfo($temped_file, PATHINFO_EXTENSION);
		$tmpfile = $this->temp_dir.'/'.$temped_file;
		$tmpfile = preg_replace('/\.[^\.]*$/', '', $tmpfile); // 判定用拡張子削除
		$tmpfile = $this->get_temped_path($tmpfile);

		// MIME出力
		if(preg_match('/(jpe?g?|png|gif|webp)/i', $ext, $matches)) {
			$matches[1] = preg_replace('/jpe?g?/', 'jpeg', $matches[1]); // MIME用にJPEG名調整
			$mime = 'image/'.$matches[1];
		}
		else if('doc'===$ext)  $mime = 'application/msword';
		else if('docx'===$ext) $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
		else if('xls'===$ext)  $mime = 'application/vnd.ms-excel';
		else if('xlsx'===$ext) $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
		else if('ppt'===$ext)  $mime = 'application/vnd.ms-powerpoint';
		else if('pptx'===$ext) $mime = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
		else if('pdf'===$ext)  $mime = 'application/pdf';
		else $mime = function_exists('mime_content_type') ? mime_content_type($tmpfile) : 'application/octet-stream';
		header('content-type: '.$mime);

		// ファイル出力
		if(is_file($tmpfile)) {
			readfile($tmpfile);
		} else {
			header('HTTP/1.0 404 Not Found');
		}
		exit;
	}

	/**
	 * 一時ファイル名のプレフィクス（xxx-）を返す。
	 * ※Windowsだと頭3文字しかとれないとかひどい仕様なのでここで吸収
	 * -------------------------------------------------------------------------------------------------
	 */
	private function _get_prefix()
	{
		return DIRECTORY_SEPARATOR==='\\'
			? substr(session_id(), 0, 2).'-'  // Windowsは先頭3文字までしか tempnam できないので、2文字＋ハイフン1文字に。
			: substr(session_id(), 0, 63).'-' // Windows以外先頭63文字まで tempnam に指定できるので、最大62文字＋ハイフン1文字に。
		;
	}

	/**
	 * 指定画像ファイルを指定のサイズ以内にリサイズ（サイズ内に収まっていれば何もしない。
	 * -------------------------------------------------------------------------------------------------
	 */
	private function _resize($file, $max_width, $max_height, $jpg_quality=-1, $png_quality=-1, $webp_quality=-1)
	{
		// ファイル情報読み出し
		list($org_width, $org_height, $type) = getimagesize($file);

		// 画像データロード
		switch ($type) {
			case IMAGETYPE_JPEG: $original = function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file) : false; break;
			case IMAGETYPE_PNG:  $original = function_exists('imagecreatefrompng')  ? @imagecreatefrompng($file)  : false; break;
			case IMAGETYPE_GIF:  $original = function_exists('imagecreatefromgif')  ? @imagecreatefromgif($file)  : false; break;
			case IMAGETYPE_WEBP: $original = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false; break;
			default: return false;
		}
		if(!$original) return false;

		// サイズ内に収まっていれば何もしない。
		if($org_width <= $max_width && $org_height <= $max_height) return true;

		// リサイズ
		if(($org_width / $org_height) <= ($max_width / $max_height)) {
			$new_width = $max_height * ($org_width / $org_height);
			$new_height = $max_height;
		} else {
			$new_width = $max_width;
			$new_height = $max_width * ($org_height / $org_width);
		}
		$canvas = imagecreatetruecolor((int)$new_width, (int)$new_height);
		imagealphablending($canvas, false); // 透過PNG対応のため
		imagesavealpha($canvas, true); // 透過PNG対応のため
		imagecopyresampled($canvas, $original, 0, 0, 0, 0, (int)$new_width, (int)$new_height, (int)$org_width, (int)$org_height);

		// 保存
		switch ($type) {
			case IMAGETYPE_JPEG:  imagejpeg($canvas, $file, $jpg_quality);   break;
			case IMAGETYPE_PNG:   imagepng($canvas, $file, $png_quality); break;
			case IMAGETYPE_GIF:   imagegif($canvas, $file);    break;
			case IMAGETYPE_WEBP:  imagewebp($canvas, $file, $webp_quality);   break;
			default: return false;
		}

		// メモリ解放
		@imagedestroy($original);
		@imagedestroy($canvas);

		return true;
	}

	/**
	 * JSONデコード済みの files データから各種 state をカウントして返す
	 * -------------------------------------------------------------------------------------------------
	 */
	static public function count_files_states($afiles)
	{
		$counts = [];
		foreach($afiles as $afile) {
			if(strlen(@$afile['state'])) {
				@$counts[$afile['state']] ++;
				if('error'!==@$afile['state'] && !@$afile['checked_delete']) @$counts['enabled'] ++;
				if('cued'===@$afile['state'] || 'uploading'===@$afile['state']) @$counts['waits'] ++;
				@$counts['all'] ++;
			}
		}
		return $counts;
	}

	/**
	 * 一時ファイル名を実際の一時ファイルパスにする
	 */
	public function get_temped_path($tmpfile)
	{
		return $this->temp_dir.'/'.$this->_get_prefix().basename($tmpfile);
	}

	/**
	 * 指定のディレクトリパスから Afile[] 用情報を生成する（JSONにして files 属性に使える）
	 * -------------------------------------------------------------------------------------------------
	 * ex. $afiles = \Kz\WebComponent\KzFile::load_afiles(__DIR__.'/uploads', '/xxx/uploads');
	 */
	static public function load_afiles($dirpath, $publicpath)
	{
		$files = [];
		$dirpath = rtrim($dirpath, '/');
		if(!($dirpath && is_dir($dirpath))) return false;
		$filepaths = glob($dirpath.'/*');
		sort($filepaths, SORT_STRING);
		foreach($filepaths as $filepath) {
			$files[] = self::load_afile($filepath, $publicpath);
		}
		return $files;
	}

	/**
	 * 指定のファイルパスから Afile 用情報を生成する
	 * -------------------------------------------------------------------------------------------------
	 * ex. $afiles[] = \Kz\WebComponent\KzFile::load_afile(__DIR__.'/uploads/dog01.jpg', '/xxx/uploads');
	 */
	static public function load_afile($filepath, $publicpath)
	{
		$afile = [
			'state'    => 'saved',
			'filename' => basename($filepath),
			'src'      => rtrim($publicpath, '/').'/'.basename($filepath),
			'size'     => filesize($filepath),
		];
		return $afile;
	}

	/**
	 * 文字列をバイト数に変換
	 * -------------------------------------------------------------------------------------------------
	 */
	public static function convert_to_bytes($size) {
		$unit = strtoupper(substr($size, -1));
		$number = (float)substr($size, 0, -1);
		switch ($unit) {
			case 'G': return $number * 1024 * 1024 * 1024;
			case 'M': return $number * 1024 * 1024;
			case 'K': return $number * 1024;
			default: return $number; // 単位がない場合はそのまま
		}
	}
}


// /**
//  * 一連の一時ファイルを全て削除する
//  * -------------------------------------------------------------------------------------------------
//  */
// function clear_temps()
// {
// 	global $config;
// 	global $temp_dir;
// 	foreach (glob($temp_dir.'/'.@$config['temp_prefix'].session_id().'-*') as $filepath) {
// 		unlink($filepath);
// 	}
// }
