<?php

global $VD_RULES;

// 写真
$VD_RULES['photo'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$files = json_decode($value, true);
	$count = count((array)array_filter($files, function($file){ return $file['state']==='temped'; }));
	if(!$count) return '1つ以上選択してください。';
	return;
};

// 資料
$VD_RULES['documents'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$files = json_decode($value, true);
	$count = count((array)array_filter($files, function($file){ return $file['state']==='temped'; }));
	if($count > 3) return '最大３つまでです。';
	return;
};
