<?php

global $VD_RULES;

// 添付ファイル１（単数）
$VD_RULES['file1'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(
		\VD::is_empty($value) && // fetch時の事前チェック
		\VD::is_empty(@$formdata['file1_temp']) // アップ済みファイルチェック
	) return 'ファイルを選択してください。';
	/*
	 * $value => [
	 *   'name' ... ファイル名
	 *   'size' ... ファイルサイズ(byte)
	 *   'type' ... MIMEタイプ(image/xxx等)
	 * ]
	*/
};

// 添付ファイル２（複数）
$VD_RULES['files2[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(
		(count((array)$value) < 2) && // fetch時の事前チェック
		(count((array)@$formdata['files2_temp']) < 2) // アップ済みファイルチェック
	) return 'ファイルを２つ以上選択してください。';
};
