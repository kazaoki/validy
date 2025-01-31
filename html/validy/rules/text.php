<?php

global $rules;
$rules = [];

// for お名前
$rules['onamae'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// 全角に変換
	$value = mb_convert_kana($value?:'', 'ASKV');
	// 入力必須
	if(!strlen($value?:'')) return 'お名前を入力してください。';
};
