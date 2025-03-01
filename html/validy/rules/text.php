<?php

global $rules;

// お名前
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// 緯度経度（[lat][lng]）
$rules['position'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	$label = ['lat'=>'緯度', 'lng'=>'経度'];
	if(\VD::is_empty($value)) return @$label[$keys[1]].'を入力してください。';
};

// 追加メール先（[1][2][3]）※配列受けルール
$rules['mail[]'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	foreach($value as $index=>$input) {
		// 全角に変換
		$value[$index] = \VD::to_zen($input);
		// 入力必須
		if(\VD::is_empty($value[$index])) $errors['mail['.$index.']'] = '追加メール先'.($index+1).'を入力してください。';
	}
};

// 追加メール先B（[][]]）※配列受けルール
$rules['mailB[]'] = function(&$value, $keys, &$formdata, &$errors, $additions)
{
	$count = 0;
	foreach($value as $index=>$input) {
		// 全角に変換
		$value[$index] = \VD::to_zen($input);
		// 入力必須
		if(!\VD::is_empty($value[$index])) $count ++;
	}
	if(!$count) return '追加メール先Bを１つ以上入力してください。';
};
