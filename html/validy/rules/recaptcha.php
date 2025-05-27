<?php

global $VD_RULES;

define('__SECRET_KEY', '6LcWmiIaAAAAAOtLA4RykvznOhoIsxop5kTPJS9s'); // for localhost

// 同意
$VD_RULES['agree'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '同意してください。';
};

// reCAPTCHA
$VD_RULES['g-recaptcha-response'] = function(&$value, $keys, &$formdata, &$errors, $adds)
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
