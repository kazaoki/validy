<?php

// [ルール定義条件]
// 1. ルールキーは要素の name またはグループ名・カスタムルール名を、ブラケットなしで指定（`user[1]`->`user`）
// 2. 第一、第二引数の「&$value」「$name」は必要に応じて「&$values」「$names」に変えてもOK。尚、$valueの内容を直接書き換えるとフォーム側にも反映される。
// 3. 第三、第四引数の「&$formdata」「$errors」は必要に応じて書き換えてOK。これも直接書き換えでフォーム側に反映される。
// 4. 第五引数の「$options」はファイル要素などの追加情報が流れてくる。JS側でカスタム情報を data-validy-optiosn に追加することで追加も可能。尚この値は変更してもフォーム側には反映されない。

/**
 * 【例】単一要素
 * -----------------------------------------------------------------------------
 * // お名前
 * $rules['onamae'] = function(&$value, $name, &$formdata, &$errors, $options) {
 *     $value = \VD::to_zen($value);
 *     if(!@strlen($value)) return 'お名前を入力してください。';
 * };
 * 
 * 【例】複数選択要素（type=checkbox、select-multiple等）
 * -----------------------------------------------------------------------------
 * // 好きな色
 * $rules['colors'] = function(&$values, $name, &$formdata, &$errors, $options) {
 *     // array_push($values, '黄');
 *     if(!count((array)$values)) return '好きな色を１つ以上選択してください。';
 * };
 * 
 * 【例】グループ要素（data-validy-groupで囲った要素をひとくくりで扱う）
 * -----------------------------------------------------------------------------
 * // 郵便番号
 * $rules['zip'] = function(&$values, $names, &$formdata, &$errors, $options) {
 *     $values['zip1'] = \VD::to_han($values['zip1']);
 *     $values['zip2'] = \VD::to_han($values['zip2']);
 *     if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
 * };
 * -> `zip` という要素自体は無いが、data-validy-error="zip" にエラーが出力される
 * 
 * 【例】カスタム要素
 * -----------------------------------------------------------------------------
 * // カスタムルール：custom_1（※name=custom_1の要素は無くてもOK）
 * $rules['custom_1'] = function(&$value, $name, &$formdata, &$errors, $options) {
 *     return 'カスタムエラー';
 * };
 * -> `custom_1` という要素自体は無いが、data-validy-error="custom_1" にエラーが出力される
 * 
 */

// 名前
$rules['onamae'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	$value = \VD::to_zen($value);
	if(!@strlen($value)) return 'お名前を入力してください。';
};

// 郵便番号
$rules['zip'] = function(&$values, $names, &$formdata, &$errors, $options)
{
	$values['zip1'] = \VD::to_han($values['zip1']);
	$values['zip2'] = \VD::to_han($values['zip2']);
	if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
};

// ワード
$rules['words'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	if('words[5]'===$name) $value= '!!!!';
};

// ファイル添付：画像
$rules['photo'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// return print_r($options,1);
};

// 性別
$rules['gender'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// $value='未回答';
	if(!strlen($value?:'')) return '性別を選択してください。';
};

// 好きな色
$rules['colors'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	// array_push($values, '黄');
	if(!count((array)$values)) return '好きな色を１つ以上選択してください。';
	// return implode(',', $values);
};

// 都道府県
$rules['pref'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// $value = '宮城県';
	if(!strlen($value)) return '都道府県を選択してください。';
};

// ライセンス
$rules['license'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	// array_push($values, '資格4');
	if(!count((array)$values)) return 'ライセンスを１つ以上選択してください。';
	// return implode(',', $values);
};

// 問い合わせ内容
$rules['message'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	$value = "ふがふが\nほげほげ";
	// return 'といおわせ！';
};

// ユーザー：年齢
$rules['age'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// return 'AGE!! '.$name.'='.$value;
};

// ユーザー：電話番号
$rules['tel'] = function(&$values, $names, &$formdata, &$errors, $options)
{
	// return 'TEL!! '.print_r($values,1).' = '.print_r($names,1);
};

// カスタムルール：custom_1（※name=custom_1の要素が無くてもOK）
$rules['custom_1'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	// return 'かすたむ1！';
};
