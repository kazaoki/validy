<?php

global $VD_RULES;

// 予約日
$VD_RULES['reserve_date'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '予約日を選択してください。';
	// 入力制限
	if(!\VD::is_date($value)) return '正しい予約日を入力してください。';
};
