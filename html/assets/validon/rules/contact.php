<?php

// error_log('Validation rule type: "contact"');

global $validations;

// for Name
$validations['onamae'] = function (&$value, &$form_data, &$errors) {

	// error_log(print_r($value, 1));
	// error_log(print_r($form_data, 1));
	// error_log(print_r($errors, 1));

	if(!@strlen($value)) {
		return 'お名前を入力してください。';
	}
};

// for Age
$validations['age'] = function (&$value, &$form_data, &$errors) {;

	if(!@strlen($value)) {
		return '年代を選択してください。';
	}
};

// for Gender
$validations['gender'] = function (&$value, &$form_data, &$errors) {;

	if(!@strlen($value)) {
		return '性別を選択してください。';
	}
};

// for Birthday
$validations['birthday'] = function (&$value, &$form_data, &$errors) {;
	
	if(!@strlen($form_data['birth_year']) || !@strlen($form_data['birth_month']) || !@strlen($form_data['birth_day'])) {
		return '生年月日を選択してください。';
	}
};

// for Zip
$validations['zip'] = function (&$value, &$form_data, &$errors) {;

	if(!@strlen($form_data['zip1']) || !@strlen($form_data['zip2'])) {
		return '郵便番号を入力してください。';
	}
};
