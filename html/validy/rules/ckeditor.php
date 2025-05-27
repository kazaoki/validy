<?php

global $VD_RULES;

// お問い合わせ内容
$VD_RULES['content'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty(trim(strip_tags($value)))) return 'お問い合わせ内容を入力してください。';
};
