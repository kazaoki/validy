<?php

global $VD_RULES;

// お名前
$VD_RULES['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// 緯度経度（[lat][lng]）
$VD_RULES['position'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	$label = ['lat'=>'緯度', 'lng'=>'経度'];
	if(\VD::is_empty($value)) return @$label[$keys[1]].'を入力してください。';
};

// 追加メール先（[1][2][3]）※配列受けルール
$VD_RULES['mail[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$value = (array)$value;
	foreach($value as $index=>$input) {
		// 全角に変換
		$value[$index] = \VD::to_zen($input);
		// 入力必須
		if(\VD::is_empty($value[$index])) $errors['mail['.$index.']'] = '追加メール先'.($index+1).'を入力してください。';
	}
};

// 追加メール先B（[][]]）※配列受けルール
$VD_RULES['mailB[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$count = 0;
	$value = (array)$value;
	foreach($value as $index=>$input) {
		// 全角に変換
		$value[$index] = \VD::to_zen($input);
		// 入力必須
		if(!\VD::is_empty($value[$index])) $count ++;
	}
	if(!$count) return '追加メール先Bを１つ以上入力してください。';
};
