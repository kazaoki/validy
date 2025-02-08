<?php

global $rules;
$rules = [];

// お名前
//   | $value => '山田 一郎'
//   | $keys  => ['onamae']
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  // 全角に変換
  $value = \VD::to_zen($value);
  // 入力必須
  if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// 郵便番号
//   | $value => ['zip1'=>'980', 'zip2'=>'0001']
//   | $keys  => ['zip']
$rules['zip'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  // 半角数字に変換
  $value['zip1'] = \VD::to_num($value['zip1']);
  $value['zip2'] = \VD::to_num($value['zip2']);
  // 入力必須
  if(
    \VD::is_empty($value['zip1']) ||
    \VD::is_empty($value['zip2'])
  ) return '郵便番号を入力してください。';
};

// 予定
//   | $value => '09:00']
//   | $keys  => ['schedules', '1', 'AM']
$rules['schedules'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  $set = [];
  if('AM'===$keys[2] && explode(':', (string)$value['AM'])[0] > 11) $set[] = 'AM';
  if('PM'===$keys[2] && explode(':', (string)$value['PM'])[0] < 12) $set[] = 'PM';
  // AM/PMのエラーを 'schedules[x]' に集約
  if(!\VD::is_empty($set))
    $errors['schedules'.$keys[1]] = '予定'.$keys[1].'の'.implode('と', $set).'が間違っています';
};

// 全体のエラーがあるか
//   | $value => null
//   | $keys  => ['all']
$rules['all'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  if(!\VD::is_empty($errors)) return '入力エラーがありますのでご確認ください。';
};
