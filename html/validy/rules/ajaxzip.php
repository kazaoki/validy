<?php

global $rules;

// 郵便番号
$rules['zip'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 変換
	$value = \VD::to_han($value);
	// 選択必須
	if(\VD::is_empty($value)) return '郵便番号を入力してください。';
	// 入力制限
	if(!\VD::is_zip($value)) return '正しい郵便番号を入力してください。';
};

// 都道府県
$rules['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '都道府県を選択してください。';
};

// 市区町村・丁目等
$rules['address1'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '市区町村・丁目等を入力してください。';
};

// // 建物名・部屋番号等
// $rules['zip'] = function(&$value, $keys, &$formdata, &$errors, $adds)
// {
// 	// 入力必須
// 	if(\VD::is_empty($value)) return '建物名・部屋番号等を入力してください。';
// };
