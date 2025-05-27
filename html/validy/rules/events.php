<?php

global $VD_RULES;

// 都道府県1
$VD_RULES['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県2
$VD_RULES['pref2'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県3
$VD_RULES['pref3'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};

// 都道府県4
$VD_RULES['pref4'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '必ず選択してください。';
};
