<?php

// error_log('Validation rule type: "contact"');

global $validations;

// for Name
$validations['onamae'] = function (&$value, &$form_data, &$errors) {

	// error_log(print_r($value, 1));
	// error_log(print_r($form_data, 1));
	// error_log(print_r($errors, 1));

	return 'なまええらー!';
};

// for Age
$validations['age'] = function (&$value, &$form_data, &$errors) {;
	return 'えいじえらー!';
};

// for Gender
$validations['gender'] = function (&$value, &$form_data, &$errors) {;
	return 'じぇんだーえらー!';
};

// for Birthday
$validations['birthday'] = function (&$value, &$form_data, &$errors) {;
	return 'ばーすでーえらー!';
};

// for Zip
$validations['zip'] = function (&$value, &$form_data, &$errors) {;

	return 'じっぷえらー!';
	
};
