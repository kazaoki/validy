<?php

global $rules;
$rules = [];

// for Email
$rules['email'] = function ($name, &$value, &$form_data, &$errors) {

	if(!@strlen($value)) {
		return 'メールアドレスを入力してください。';
	}
};
