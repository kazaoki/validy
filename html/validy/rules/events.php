<?php

global $rules;

// 都道府県1
$rules['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県2
$rules['pref2'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県3
$rules['pref3'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県4
$rules['pref4'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};
