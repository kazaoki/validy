<?php


// 名前
$rules['onamae'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	$value = \VD::to_zen($value);
	if(!@strlen($value)) return 'お名前を入力してください。';
};

// 郵便番号
$rules['zip'] = function (&$values, $names, &$formdata, &$errors, $options)
{
	$values['zip1'] = \VD::to_han($values['zip1']);
	$values['zip2'] = \VD::to_han($values['zip2']);
	if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
};

// ワード
$rules['words'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	if('words[5]'===$name) $value= '!!!!';
};

// ファイル添付：画像
$rules['photo'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	return 'ふぉと';
};

// TODO: 存在しないルールがあっても要素がないと通ってしまうので、ちゃんとしたい
$rules['aaa'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	return 'aaa';
};
