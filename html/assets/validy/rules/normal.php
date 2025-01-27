<?php


// 名前
$rules['onamae'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	$value = \VD::to_zen($value);
	if(!@strlen($value)) return 'お名前を入力してください。';
};

// 郵便番号
$rules['zip'] = function (&$values, $names, &$formdata, &$errors, $options)
{
	$values['zip1'] = \VD::to_han($values['zip1']);
	$values['zip2'] = \VD::to_han($values['zip2']);
	if(!($values['zip1'] && $values['zip2'])) return '郵便番号を入力してください。';
};

// ワード
$rules['words'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	if('words[5]'===$name) $value= '!!!!';
};

// ファイル添付：画像
$rules['photo'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	return 'ふぉと';
};

// 性別
$rules['gender'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	$value='未回答';
	return 'せいべつ！';
	;
};

// 好きな色
$rules['colors'] = function (&$values, $name, &$formdata, &$errors, $options)
{
	error_log('??????????'); // TODO: チェックボックス１つも選択されていない場合はここすら来ないのは問題である。対処する。
	array_push($values, '青');
	return 'すきないろ！';
	;
};

// 都道府県
$rules['pref'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	$value = '宮城県';
	return 'すきなけん！';
};

// ライセンス
$rules['license'] = function (&$values, $name, &$formdata, &$errors, $options)
{
	array_push($values, '資格4');
	return 'ライセンス！';
};

// 問い合わせ内容
$rules['message'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	$value = "ふがふが\nほげほげ";
	return 'といおわせ！';
};

// ユーザー：年齢
$rules['age'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	return 'AGE!! '.$name.'='.$value;
};

// ユーザー：電話番号
$rules['tel'] = function (&$values, $names, &$formdata, &$errors, $options)
{
	
	error_log('!!!!!!'.array_keys($names)[0]);
	return 'TEL!! '.print_r($values,1).' = '.print_r($names,1);
};

// TODO: 存在しないルールがあっても要素がないと通ってしまうので、ちゃんとしたい
$rules['aaa'] = function (&$value, $name, &$formdata, &$errors, $options)
{
	return 'aaa';
};
