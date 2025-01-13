<?php

global $rules;
$rules = [];

// for Name
$rules['onamae'] = function ($name, &$value, &$formdata, &$errors)
{
	// 全角に変換
	$value = mb_convert_kana($value?:'', 'ASKV');

	if(!@strlen($value)) {
		return 'お名前を入力してください。';
	}
};

// for Age
$rules['age'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return '年代を選択してください。';
	}
};

// for Gender
$rules['gender'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return '性別を選択してください。';
	}
};

// for Birthday
$rules['birth_year'] = function ($name, &$value, &$formdata, &$errors)
{
	// 必須チェック
	if(!(
		@strlen($formdata['birth_year']) &&
		@strlen($formdata['birth_month']) &&
		@strlen($formdata['birth_day'])
	)) {
		return '生年月日を選択してください。';
	}

	// 正しい日付チェック
	if(!checkdate($formdata['birth_month'], $formdata['birth_day'], $formdata['birth_year'])) {
		return '正しい生年月日を選択してください。';
	}
};

// for Zip
$rules['zip1'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!(@strlen($formdata['zip1']) && @strlen($formdata['zip2']))) {
		return '郵便番号を入力してください。';
	}
};

// for Colors
$rules['colors'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!($value && is_array($value))) return 'カラーを１つ以上選択してください。';
	if(in_array('赤', $value)) {
		$errors['colors_note'] = '情熱的な赤ですね！';
	}
};

// // for Hope
// $rules['hope_year'] = function ($name, &$value, &$formdata, &$errors)
// {
// 	;
// 	error_log('hope_year: '.$name);
// };

$rules['/^hope_year\[([0-9]+)\]$/'] = function ($name, &$value, &$formdata, &$errors, $matches)
{
	$num = $matches[1];
	$year = @$formdata["hope_year[{$num}]"];
	$month = @$formdata["hope_month[{$num}]"];
	$day = @$formdata["hope_day[{$num}]"];

	// 必須チェック
	if(1===intval($num)) { // Hope1 のみ必須
		if(!(
			@strlen($year) &&
			@strlen($month) &&
			@strlen($day)
		)) {
			return '希望日'.$num.'を選択してください。';
		}
	}

	// いずれか選択済みなら正しい日付チェック
	if(@strlen($year) || @strlen($month) || @strlen($day)) {
		if(!@checkdate($month?:null, $day?:null, $year?:null)) {
			return '希望日'.$num.'の正しい生年月日を選択してください。';
		}
	}
};
