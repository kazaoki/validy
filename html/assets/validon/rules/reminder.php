<?php

global $validations;

// for Email
$validations['email'] = function (&$value, &$form_data, &$errors) {

	if(!@strlen($value)) {
		return 'メールアドレスを入力してください。';
	}
};
