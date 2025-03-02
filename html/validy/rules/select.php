<?php

global $rules;

// 都道府県
$rules['pref'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 選択必須
	if(\VD::is_empty($value)) return '都道府県を１つ以上選択してください。';
	// $value = '福島県';
};

// 取得免許
$rules['license[]'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 選択必須
	if(\VD::is_empty($value)) return '取得免許を１つ以上選択してください。';
	// $value= ['資格1', '資格4'];
};
