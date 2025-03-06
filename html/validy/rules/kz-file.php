<?php

global $rules;

// 写真
$rules['photo'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	error_log('!!!! PHOTO !!!!!');
	error_log($value);

	$v = json_decode($value, true);
	
	return;
	
	// // 選択必須
	// if(
	// 	\VD::is_empty($value) && // fetch時の事前チェック
	// 	\VD::is_empty(@$formdata['file1_temp']) // アップ済みファイルチェック
	// ) return 'ファイルを選択してください。';
	/*
	 * $value => [
	 *   'name' ... ファイル名
	 *   'size' ... ファイルサイズ(byte)
	 *   'type' ... MIMEタイプ(image/xxx等)
	 * ]
	*/
};

// 資料
$rules['documents'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	error_log('!!!! DOCUMENTS !!!!!');
	error_log($value);

	$v = json_decode($value, true);
	
	return;
};
