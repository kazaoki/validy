<?php require __DIR__.'/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form test</title>
<link rel="stylesheet" href="./style.css">
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script src="/validy/validy.js"></script>
</head>
<body>
<main>
<ul class="form-list">

  <!-- 総合サンプル -->
  <li><?php include __DIR__.'/forms/sample/index.php' ?></li>

  <!-- text -->
  <li><?php include __DIR__.'/forms/text/index.php' ?></li>

  <!-- radio -->
  <li><?php include __DIR__.'/forms/radio/index.php' ?></li>

  <!-- checkbox -->
  <li><?php include __DIR__.'/forms/checkbox/index.php' ?></li>

  <!-- select -->
  <li><?php include __DIR__.'/forms/select/index.php' ?></li>

  <!-- textarea -->
  <li><?php include __DIR__.'/forms/textarea/index.php' ?></li>

  <!-- ファイル添付（標準） -->
  <li><?php include __DIR__.'/forms/file/index.php' ?></li>

  <!-- kz-file -->
  <li><?php include __DIR__.'/forms/kz-file/index.php' ?></li>

  <!-- Vue.JS -->
  <li><?php include __DIR__.'/forms/vue/index.php' ?></li>

  <!-- jQueryカレンダー -->
  <li><?php include __DIR__.'/forms/calendar/index.php' ?></li>

  <!-- AjaxZip -->
  <li><?php include __DIR__.'/forms/ajaxzip/index.php' ?></li>

  <!-- CKEditor -->
  <li><?php include __DIR__.'/forms/ckeditor/index.php' ?></lis=>

  <!-- reCAPTCHA -->
  <li class="now"><?php include __DIR__.'/forms/recaptcha/index.php' ?></li>

</ul>
</main>
</body>
</html>
