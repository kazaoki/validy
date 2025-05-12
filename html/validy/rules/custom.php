<?php

global $rules;

// 午前中しか送信できない
$rules['am_only'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	return 'aaaaaaa';
};
