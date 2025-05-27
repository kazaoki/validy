<?php

global $VD_RULES;

// 都道府県
$VD_RULES['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '都道府県を１つ以上選択してください。';
	// $value = '福島県';
};

// 取得免許
$VD_RULES['license[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '取得免許を１つ以上選択してください。';
	// $value= ['資格1', '資格4'];
};
