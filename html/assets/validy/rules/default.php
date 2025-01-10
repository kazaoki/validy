<?php

global $rules;
$rules = [];

// 名前
$rules['name'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return 'お名前を入力してください。';
	}
};

// 年齢
$rules['age'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return '年齢を入力してください。';
	}
};

// Eメール
$rules['email'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return 'Eメールを入力してください。';
	}
};
