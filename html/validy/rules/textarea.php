<?php

global $rules;

// コメント
$rules['comment'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return 'コメントを入力してください。';
};
