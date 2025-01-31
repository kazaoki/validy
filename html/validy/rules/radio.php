<?php

global $rules;
$rules = [];

// for 性別
$rules['gender'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// 選択必須
	if(!strlen($value?:'')) return '性別をいずれか選択してください。';
};
