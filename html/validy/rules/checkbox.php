<?php

global $rules;

// 好きな色（添字なし）
$rules['colors_A'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 選択必須
	if(\VD::is_empty($value)) return '好きな色を１つ以上選択してください。';
};

// 好きな色（キーなし添字 <code>[]</code>）
$rules['colors_B'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 選択必須
	if(\VD::is_empty($value)) return '好きな色を１つ以上選択してください。';

	// 「未回答」にチェックを入れてる場合は他の選択肢は強制的に無効にする
	if(in_array('未回答', (array)$value)) array_splice($value, 0, count($value), ['未回答']);
};

// 好きな色（キーあり添字 <code>[xxx]</code>）
$rules['colors_C'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
	// 選択必須
	if(\VD::is_empty($value)) return '好きな色を１つ以上選択してください。';

	// 「未回答」にチェックを入れてる場合は他の選択肢は強制的に無効にする
	if('未回答'===@$value['zzz']['123']) {
		array_splice($value, 0, count($value));
		$value['zzz']['123'] = '未回答';
	}
};
