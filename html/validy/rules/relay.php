<?php

global $rules;

// 知った媒体
$rules['media'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 必須
	if(\VD::is_empty($value)) return '1つ以上選択してください。';
};

// その他入力
$rules['media_etc'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 必須
	if(in_array('その他', (array)@$formdata['media'])) {
		if(\VD::is_empty($value)) return 'その他を入力してください。';
	}
};
