<?php

global $rules;
$rules = [];

// お名前
$rules['onamae'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
{
	// 全角に変換
	$value = mb_convert_kana((string)$value, 'ASKV');
	// 入力必須
	if(!strlen((string)$value)) return 'お名前を入力してください。';
};
