<?php

global $rules;

// 添付ファイル１（単数）
$rules['file1'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 選択必須
	if(\VD::is_empty($value)) return '添付ファイル１を選択してください。';
};

// 添付ファイル２（複数）
$rules['files2'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 選択必須
	if(\VD::is_empty($value)) return '添付ファイル２を１つ以上選択してください。';
};
