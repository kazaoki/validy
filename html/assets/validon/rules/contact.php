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
$validations['birthday'] = function (&$value, &$formdata, &$errors) {;
	
	if(!@strlen($formdata['birth_year']) || !@strlen($formdata['birth_month']) || !@strlen($formdata['birth_day'])) {
		return '生年月日を選択してください。';
	}
};

// for Zip
$validations['zip'] = function (&$value, &$formdata, &$errors) {;

	if(!@strlen($formdata['zip1']) || !@strlen($formdata['zip2'])) {
		return '郵便番号を入力してください。';
	}
};

// for Hope
$validations['/^hopedate_([0-9]+)$/'] = function (&$formdata, &$errors, $matches) {;

	$num = $matches[1];
	$year = $formdata["hope_year[{$num}]"];
	$month = $formdata["hope_month[{$num}]"];
	$day = $formdata["hope_day[{$num}]"];

	// $errors["hopedate_{$num}"] = 'ああああああああああ';
	return '希望日'.$num.'を選択してください。';
};
