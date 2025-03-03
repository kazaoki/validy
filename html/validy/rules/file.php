<?php

global $rules;

// 添付ファイル１（単数）
$rules['file1'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return 'ファイル選択してください。';
	/*
	 * $value => [
	 *   'name' ... ファイル名
	 *   'size' ... ファイルサイズ(byte)
	 *   'type' ... MIMEタイプ(image/xxx等)
	 * ]
	*/
};

// 添付ファイル２（複数）
$rules['files2[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(count((array)$value) < 2) return 'ファイルを２つ以上選択してください。';
};
