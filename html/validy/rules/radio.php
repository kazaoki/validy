<?php

global $VD_RULES;

// 性別
$VD_RULES['gender'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '性別をいずれか選択してください。';
	// $value = '男性';
	// $value = '';
};
