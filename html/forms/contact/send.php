<?php
$ng = [];
require __DIR__.'/../../validy/validy.php';
require __DIR__.'/../../validy/rules/contact.php';
if(!__CSRF_AUTH($formdata['_csrf'], 'contact')) $ng['csrf'] = '失敗';
$errors = \VD::validation();
if(!\VD::is_empty($errors)) $ng['validation'] = '失敗';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form 汎用お問い合わせ</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>汎用お問い合わせ</h2>
    <ul>
      <li class="result-<?= \VD::is_empty(@$ng['csrf']) ? 'ok' : 'ng' ?>">CSRFチェック ... <?= @$ng['csrf'] ?: 'OK' ?></li>
      <li class="result-<?= \VD::is_empty(@$ng['validation']) ? 'ok' : 'ng' ?>">最終バリデーション ... <?= @$ng['validation'] ?: 'OK' ?></li>
    </ul>
  </li>
</ul>

<br>
<div>
  <a href="/contact.php">&laquo; Index</a>
</div>

</main>
</body>
</html>
