<?php

global $rules;

// お名前
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// 緯度経度（[lat][lng]）@個別処理
$rules['@position'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 全角に変換
	$value = \VD::to_zen($value);

	// 入力必須
	$label = ['lat'=>'緯度', 'lng'=>'経度'];
	if(\VD::is_empty($value)) return @$label[$keys[1]].'を入力してください。';
};
