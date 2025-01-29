<?php

/**
 * 多次元配列変数を１次元キーにフラット化
 */
function toFlattedArray($array, $prefix='') {
  $result = [];
  foreach ($array as $key => $value) {
    $fullKey = $prefix==='' ? $key : $prefix.'['.$key.']';
    if (is_array($value)) {
      $result += toFlattedArray($value, $fullKey);
    } else {
      $result[$fullKey] = $value;
    }
  }
  return $result;
}

// rules
// $user[1]~[3]のそれぞれが$valuesにセットされそれぞれ実行される
// $values ... ['onamae'=>'', 'licenses'=>[]]
// $names ... ['onamae'=>'user[1][onamae]', 'licenses'=>'user[1][licenses][]']
$rules['user'] = function(&$values, $names, &$formdata, &$errors) {
  if(!strlen($values['onamae']?:'')) {
    $errors[$names['onamae']] = 'ユーザー名を入力してください。';
  }
  if(!count((array)$values['licenses'])) {
    $errors[$names['licenses']] = '１つ以上のライセンスを選択してください。';
  }
};
// 単発ならこう書ける
$rules['message'] = function(&$value, $name, &$formdata, &$errors) {
  if(!strlen($value?:'')) {
    return 'ユーザー名を入力してください。';
  }
};


?>

<textarea style="width:400px;height:500px"><?php var_dump($_POST) ?></textarea>
<textarea style="width:400px;height:500px"><?php var_dump(toFlattedArray($_POST)) ?></textarea>
