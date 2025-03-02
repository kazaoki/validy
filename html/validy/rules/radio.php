<?php

global $rules;

// 性別
$rules['gender'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 選択必須
	if(\VD::is_empty($value)) return '性別をいずれか選択してください。';
	// $value = '男性';
	// $value = '';
};
