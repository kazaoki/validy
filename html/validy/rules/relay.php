<?php

global $VD_RULES;

// 知った媒体
$VD_RULES['media'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 必須
	if(\VD::is_empty($value)) return '1つ以上選択してください。';
};

// その他入力
$VD_RULES['media_etc'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 必須
	if(in_array('その他', (array)@$formdata['media'])) {
		if(\VD::is_empty($value)) return 'その他を入力してください。';
	}
};
