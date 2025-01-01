<?php

// error_log('Validation rule type: "contact"');

global $validations;

// for Name
$validations['onamae'] = function (&$value, &$formdata, &$errors) {

	// error_log(print_r($value, 1));
	// error_log(print_r($formdata, 1));
	// error_log(print_r($errors, 1));

	if(!@strlen($value)) {
		return 'お名前を入力してください。';
	}
};

// for Age
$validations['age'] = function (&$value, &$formdata, &$errors) {;

	if(!@strlen($value)) {
		return '年代を選択してください。';
	}
};

// for Gender
$validations['gender'] = function (&$value, &$formdata, &$errors) {;

	if(!@strlen($value)) {
		return '性別を選択してください。';
	}
};

// for Birthday
$validations['birth_year'] = function (&$value, &$formdata, &$errors) {;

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
$validations['zip1'] = function (&$value, &$formdata, &$errors) {;

	if(!(@strlen($formdata['zip1']) && @strlen($formdata['zip2']))) {
		return '郵便番号を入力してください。';
	}
};

// for Hope
$validations['/^hope_year\[([0-9]+)\]$/'] = function ($value, &$formdata, &$errors, $matches) {

	$num = $matches[1];
	$year = $formdata["hope_year[{$num}]"];
	$month = $formdata["hope_month[{$num}]"];
	$day = $formdata["hope_day[{$num}]"];

	// 必須チェック
	if('1'===$num) { // Hop1 のみ必須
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
