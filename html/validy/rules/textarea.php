<?php

global $VD_RULES;

// コメント
$VD_RULES['comment'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{


	error_log('★★★★★★★ '.mb_strlen($value));
	
	// 選択必須
	if(\VD::is_empty($value)) return 'コメントを入力してください。';
};
