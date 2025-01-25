<?php

// 名前
$rules['onamae'] = function (&$value, $name, &$formdata, &$errors)
{

	error_log(print_r($value,1));
	error_log(print_r($name,1));
	
	$value = \VD::to_zen($value);
	if(!@strlen($value)) return 'お名前を入力してください。';
};

// // 郵便番号
// $rules['zip'] = function (&$values, $name, &$formdata, &$errors)
// {
// 	$values['zip1'] = \VD::to_han($values['zip1']);
// 	$values['zip2'] = \VD::to_han($values['zip2']);
// 	if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
// };


// global $formdata;
// global $errors;
// global $rules;
// $rules = [];

// // ルールキーは[]や[xxx]を含めない

// // 名前
// $rules['onamae'] = function (&$value)
// {
// 	$value = \VD::to_zen($value);
// 	if(!@strlen($value)) {
// 		return 'お名前を入力してください。';
// 	}
// };

// // 年齢
// $rules['age'] = function (&$value)
// {
// 	if(!@strlen($value)) {
// 		return '年齢を入力してください。';
// 	}
// };

// // Eメール
// $rules['email'] = function (&$value)
// {
// 	if(!@strlen($value)) {
// 		return 'Eメールを入力してください。';
// 	}
// };

// // 郵便番号（グループ）
// $rules['zip'] = function (&$values)
// {
// 	$values['zip1'] = \VD::to_han($values['zip1']);
// 	$values['zip2'] = \VD::to_han($values['zip2']);
// 	if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
// };

// // 色（グループ）
// $rules['colors'] = function (&$values)
// {
// 	if(!count((array)$values['colors'])) return '色を１つ以上選択してください。';
// };

// // 色２（グループなし）
// $rules['colors2'] = function (&$value)
// {
// 	if(!count((array)$value)) return '色２を１つ以上選択してください。';
// };

// $rules['zip'] = function(&$values, $name, &$formdata, &$errors)
// {
// 	// $values = ['zip1[1]' => '123', 'zip2[1]' => '456'];
// 	// $name = 'zip[1]';
// 	// 
// 	// 
// 	// 
// 	// 
// 	// 
// 	// 
// 	return 'ここにまとめたエラーを';
// };
