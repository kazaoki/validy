<?php

global $VD_RULES;

// 午前中しか送信できない
$VD_RULES['am_only'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	return 'aaaaaaa';
};
