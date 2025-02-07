<?php

global $rules;
$rules = [];

// 好きな色（添字なし）
$rules['colors_A'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	error_log('A: '.$name);

	// 選択必須
	if(!strlen($value?:'')) return '好きな色を１つ以上選択してください。';
};

// 好きな色（キーなし添字 <code>[]</code>）
$rules['colors_B'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	error_log('A: '.$name);

	// 選択必須
	if(!count((array)$values)) return '好きな色を１つ以上選択してください。';

	// 「未回答」にチェックを入れてる場合は他の選択肢は強制的に無効にする
	if(in_array('未回答', $values)) $values = ['未回答'];
};

// 好きな色（キーあり添字 <code>[xxx]</code>）
$rules['colors_C'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	error_log('A: '.$name);

	// 選択必須
	if(!count((array)$values)) return '好きな色を１つ以上選択してください。';

	// 「未回答」にチェックを入れてる場合は他の選択肢は強制的に無効にする
	if(in_array('未回答', $values)) $values = ['未回答'];
};
