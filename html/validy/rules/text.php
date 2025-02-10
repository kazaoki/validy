<?php

global $rules;

// お名前
//   | $value => '山田 一郎'
//   | $keys  => ['onamae']
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};
