<?php

global $rules;
$rules = [];

// for Name
$rules['name'] = function ($name, &$value, &$formdata, &$errors)
{
	if(!@strlen($value)) {
		return 'お名前を入力してください。';
	}
};
