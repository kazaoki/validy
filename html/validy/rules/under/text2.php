<?php

global $VD_RULES;

// テキスト
$VD_RULES['text'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'テキストを入力してください。';
};

// テキストB
$VD_RULES['text_b'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'テキストBを入力してください。';
};
