<?php

global $rules;

// お名前
//   | $value => '山田 一郎'
//   | $keys  => ['onamae']
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// お名前（フリガナ）
//   | $value => 'ヤマダ イチロウ'
//   | $keys  => ['onamae_kana']
$rules['onamae_kana'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角カナに変換
	$value = \VD::to_kata($value);
	$value = \VD::to_zen($value); // 空白も全角に
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前（フリガナ）を入力してください。';
	// 入力制限
	if(!\VD::is_kata($value)) return '全角カタカナのみで入力してください。（空白は許可）';
};

// 郵便番号
//   | $value => ['zip1'=>'980', 'zip2'=>'0001']
//   | $keys  => ['zip']
$rules['zip'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角数字に変換
	$value['zip1'] = \VD::to_num(@$value['zip1']);
	$value['zip2'] = \VD::to_num(@$value['zip2']);
	// 入力必須
	if(
		\VD::is_empty($value['zip1']) ||
		\VD::is_empty($value['zip2'])
	) return '郵便番号を入力してください。';
};

// 予定
//   | $value => '09:00']
//   | $keys  => ['schedules', '1', 'AM']
$rules['schedules'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// １つ目のみ必須チェック
	if(1===(int)$keys[1]) {
		if(\VD::is_empty($value)) return '予定'.$keys[1].'の'.$keys[2].'を入力してください。';
	}
	// AM/PMの判定
	if(!\VD::is_empty($value)) {
		if('AM'===$keys[2] && explode(':', (string)$value)[0] > 11) return '予定'.$keys[1].'のAMの時間が間違っています';
		if('PM'===$keys[2] && explode(':', (string)$value)[0] < 12) return '予定'.$keys[1].'のPMの時間が間違っています';
	}
};

// 全体のエラーがあるか
//   | $value => null
//   | $keys  => ['all']
$rules['all'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(!\VD::is_empty($errors)) return '入力エラーがありますのでご確認ください。';
};
