<?php
require __DIR__.'/../../validy/validy.php';
require __DIR__.'/../../validy/rules/checkbox.php';
$errors = \VD::validation();
if(array_keys($errors)) {
  http_response_code(400);
  echo 'Unexpected error occurred: '.implode(', ', array_keys($errors));
  exit;
}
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
  <li>
    <h2>checkbox</h2>
    <p>
      正常完了
    </p>
  </li>
</ul>

<br>
<div>
  <a href="/">&laquo; Index</a>
</div>

</main>
</body>
</html>
