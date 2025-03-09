<?php

global $rules;

// お問い合わせ内容
$rules['content'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty(trim(strip_tags($value)))) return 'お問い合わせ内容を入力してください。';
};
