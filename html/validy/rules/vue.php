<?php

global $rules;

// 申し込み人数
$rules['count'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(\VD::is_empty($value)) return '申し込み人数を選択してください。';
};

// 申込者：お名前
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 入力必須
	if(1===(int)@$keys[1] && \VD::is_empty($value)) return '1人目のお名前の入力は必須です。';
};

// 申込者：ファイル
$rules['file'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 1人目のみ選択必須
	if(1===(int)@$keys[1]) {
		if(
			\VD::is_empty($value) && // fetch時の事前チェック
			\VD::is_empty(@$formdata['file_tempname']) // アップ済みファイルチェック
		) return '1人目はファイル必須です。';
	}
};
