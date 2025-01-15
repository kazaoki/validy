<?php

global $_POST_RAW;
global $rules;
global $errors;

// ルール定義

$rules['users_name'] = function (&$values, &$formdata, &$errors)
{

	$values['user[1][name]'] = strtolower($values['user[1][name]']);
return;
	var_dump([
		'$values'   => $values,
		'$formdata' => $formdata,
		'$errors'   => $errors
	]);
};

// HTML要素
/*
 * <input name="user[1][name]" value="AAA" data-validy-rule="users_name">
 * <input name="user[1][age]"  value="10"  data-validy-rule="users_age">
 * <input name="user[2][name]" value="BBB" data-validy-rule="users_name">
 * <input name="user[3][age]"  value="20"  data-validy-rule="users_age">
 */

// キー文字列からPOSTを取得する関数（参照返し）
function &getpost_by_key($key) {
    $keys = explode('[', str_replace([']', '"', "'"], '', $key)); // 'user', '1', 'name'
    $temp = &$_POST;
    foreach ($keys as $k) {
        if (!strlen($k)) continue;
        if (!isset($temp[$k])) {
            $temp = null;
            break;
        }
        $temp = &$temp[$k];
    }
    return $temp;
};

// 入力値例
$_POST['user'][1]['name'] = 'AAA';
$_POST['user'][1]['age']  = '10';
$_POST['user'][2]['name'] = 'BBB';
$_POST['user'][2]['age']  = '20';
// 入力値をフラットなキーに変換（参照渡しで$_POSTとリンクしてるので直接書き換えOK!）
$_POST_RAW['user[1][name]'] = &getpost_by_key('[user][1][name]');
$_POST_RAW['user[1][age]']  = &getpost_by_key('[user][1][age]');
$_POST_RAW['user[2][name]'] = &getpost_by_key('[user][2][name]');
$_POST_RAW['user[2][age]']  = &getpost_by_key('[user][2][age]');

// fetch前にruleまとめる
// body.append('VD__users_name', ['user[1][name]', 'user[2][name]']);
// body.append('VD__users_age', ['user[1][age]', 'user[2][age]']);

// バリデーションコア

// $_POST_RAW['VD__users_name']

$values = [
	'user[1][name]' => &$_POST_RAW['user[1][name]'],
	'user[2][name]' => &$_POST_RAW['user[2][name]'],
];
$rules['users_name']($values, $_POST_RAW, $error);

	var_dump([
		'$values'   => $values,
		'$_POST_RAW' => $_POST_RAW,
	]);

// $rules['users_name']('user[1][name]', $_POST_RAW['user[1][name]'], $_POST_RAW, $error);
