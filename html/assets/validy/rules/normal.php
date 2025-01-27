<?php

// 1. ルールキーはすべてブラケットなしに
// 2. 配列要素なら最初に \VD::set_array($values); を書いて定義しておくこと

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
	return 'ふぉと';
};

// 性別
$rules['gender'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	$value='未回答';
	return 'せいべつ！';
};

// 好きな色
$rules['colors'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	\VD::set_array($values); // 配列として宣言
	// array_push($values, '黄');

	if(!count((array)$values)) return '好きな色を１つ以上選択してください。';
	// return implode(',', $values);
};

// 都道府県
$rules['pref'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	$value = '宮城県';
	return 'すきなけん！';
};

// ライセンス
$rules['license'] = function(&$values, $name, &$formdata, &$errors, $options)
{
	\VD::set_array($values); // 配列として宣言

	array_push($values, '資格4');
	if(!count((array)$values)) return 'ライセンスを１つ以上選択してください。';
	return implode(',', $values);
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
	// error_log('!!!!!!'.array_keys($names)[0]);
	// return 'TEL!! '.print_r($values,1).' = '.print_r($names,1);
};

// カスタムルール：custom_1（※name=custom_1の要素は無くてもOK）
$rules['custom_1'] = function(&$value, $name, &$formdata, &$errors, $options)
{
	return 'かすたむ！';
};
