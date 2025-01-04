<?php
require __DIR__ . '/assets/validy/validy.php';

// 最終バリデーション
global $rules;
require __DIR__.'/assets/validy/rules/contact.php';
$errors = \VD::validate($_FORM);
if(array_keys($errors)) {
  http_response_code(400);
  echo 'Unexpected error occurred: '.implode(', ', array_keys($errors));
  exit;
}









// CSRF対策用のトークンチェック
if(!isset($_FORM['_csrf'])) {
  http_response_code(400);
  echo 'Unexpected error occurred: CSRF token is missing';
  exit;
}
if(!\VD::check_csrf_token($_FORM['_csrf'], 'contact')) {
  http_response_code(400);
  echo 'Unexpected error occurred: CSRF token is invalid';
  exit;
}

// reCaptcha認証などあればここで
//

// ここでメール送信などの処理を行う
// jp_send_mail();

// var_dump(@$_FORM); exit;

// 完了画面へ移動
header('Location: ./finish.php');

