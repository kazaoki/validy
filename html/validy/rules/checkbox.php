<?php

global $VD_RULES;

// 好きな色（添字なし）
$VD_RULES['colors_A'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '好きな色を１つ以上選択してください。';
};

// 好きな色（キーなし添字 <code>[]</code>）
$VD_RULES['colors_B[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 選択必須
	if(\VD::is_empty($value)) return '好きな色を１つ以上選択してください。';
	// 「未回答」にチェックを入れてる場合は他の選択肢は強制的に無効にする
	if(in_array('未回答', $value)) $value = ['未回答'];
};
