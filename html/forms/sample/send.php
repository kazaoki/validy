<?php
$ng = [];
require __DIR__.'/../../validy/validy.php';
require __DIR__.'/../../validy/rules/sample.php';
if(!__CSRF_AUTH($formdata['_csrf'], 'sample')) $ng['csrf'] = '失敗';
$errors = \VD::validation();
if(array_keys($errors)) $ng['validation'] = '失敗';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form test</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li class="result-<?= \VD::is_empty($ng) ? 'ok' : 'ng' ?>">
    <h2>sample</h2>
    <ul>
      <li>CSRFチェック ... <?= $ng['csrf'] ?? 'OK' ?></li>
      <li>最終バリデーション ... <?= $ng['validation'] ?? 'OK' ?></li>
    </ul>
  </li>
</ul>

<br>
<div>
  <a href="/">&laquo; Index</a>
</div>

</main>
</body>
</html>
