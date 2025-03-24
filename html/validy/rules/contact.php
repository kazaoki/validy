<?php

global $rules;

// Google reCAPTCHA keys for localhost
define('__SECRET_KEY', '6LcWmiIaAAAAAOtLA4RykvznOhoIsxop5kTPJS9s');

// お問い合わせの種類
$rules['about'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return 'いずれか1つ以上選択してください。';
};

// お名前
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// お名前（フリガナ）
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

// 住所：郵便番号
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

// 住所：都道府県
$rules['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '都道府県を選択してください。';
};

// 住所：市区町村・番地
$rules['address1'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '市区町村・番地を入力してください。';
};

// 住所：建物名・部屋番号等
$rules['address2'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '建物名・部屋番号等を入力してください。';
};

// // 性別
// $rules['gender'] = function(&$value, $keys, &$formdata, &$errors, $adds)
// {
// 	// 選択必須
// 	if(\VD::is_empty($value)) return '性別をどちらか選択してください。';
// };

// 年齢
$rules['age'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角英数字に変換
	$value = \VD::to_num($value);
	// 入力必須
	// if(\VD::is_empty($value)) return '年齢を入力してください。';
	if(!\VD::is_empty($value)) {
		if(!\VD::is_num($value)) return '数字のみ入力してください。';
	}
};

// 電話番号
$rules['tel'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角数字に変換
	$value = \VD::to_num(@$value);
	// 入力必須
	if(\VD::is_empty($value)) return '電話番号を入力してください。';
	if(!\VD::is_tel($value)) return '正しい電話番号を入力してください。';
};

// メールアドレス
$rules['email'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角に変換
	$value = \VD::to_han($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'メールアドレスを入力してください。';
	if(!\VD::is_email($value, 1)) return '正しいメールアドレスを入力してください。';
};
$rules['email2'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角に変換
	$value = \VD::to_han($value);
	// 入力必須
	if(\VD::is_empty($value)) return '確認用メールアドレスを入力してください。';
	if($value!==$formdata['email']) return '同じメールアドレスを入力してください。';
};

// お問い合わせ内容
$rules['content'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return 'お問い合わせ内容を入力してください。';
};

// 同意
$rules['agree'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return 'チェックを入れてください。';
};

// reCAPTCHA
$rules['g-recaptcha-response'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// チェック必須
	if(\VD::is_empty($value)) {
		$_SESSION['__validy_reCAPTCHA_result'] = null;
		return 'チェックを入れてください。';
	}

	// 認証終わってるのならスルー
	if(@$_SESSION['__validy_reCAPTCHA_result']) return;

	// トークン認証
	$context = [
		'http' => [
			'method'  => 'POST',
			'header'  => implode("\r\n", ['Content-Type: application/x-www-form-urlencoded']),
			'content' => http_build_query([
				'secret'   => __SECRET_KEY,
				'response' => $value,
				'remoteip' => $_SERVER['REMOTE_ADDR'],
			])
		]
	];
	$json = file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, stream_context_create($context));
	$json = json_decode($json, true);
	if(@$json['success']) {
		$_SESSION['__validy_reCAPTCHA_result'] = true;
	} else {
		return 'reCAPTCHA が正しく認証されませんでした。';
	}
};
