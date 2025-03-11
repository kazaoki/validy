<?php require __DIR__.'/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form test</title>
<link rel="stylesheet" href="./style.css">
<script src="/validy/validy.js"></script>
</head>
<body>
<main>
<nav>
  <a href="./">パーツテスト</a>｜<b>汎用お問い合わせフォーム</b>
</nav>
<ul class="form-list">
  <li><?php include __DIR__.'/forms/contact/index.php' ?></li>     <!-- 汎用お問い合わせ -->
</ul>
</main>
</body>
</html>
