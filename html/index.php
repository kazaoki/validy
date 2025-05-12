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
  <b>パーツテスト</b>｜<a href="./contact.php">汎用お問い合わせフォーム</a>
</nav>
<ul class="form-list">
  <li><?php include __DIR__.'/forms/custom/index.php' ?></li>       <!-- custom -->
  <li><?php include __DIR__.'/forms/events/index.php' ?></li>       <!-- events -->
  <li><?php include __DIR__.'/forms/text/index.php' ?></li>       <!-- text -->
  <li><?php include __DIR__.'/forms/text2/index.php' ?></li>       <!-- text2 -->
  <li><?php include __DIR__.'/forms/relay/index.php' ?></li>       <!-- relay -->
  <li><?php include __DIR__.'/forms/radio/index.php' ?></li>      <!-- radio -->
  <li><?php include __DIR__.'/forms/checkbox/index.php' ?></li>   <!-- checkbox -->
  <li><?php include __DIR__.'/forms/select/index.php' ?></li>     <!-- select -->
  <li><?php include __DIR__.'/forms/textarea/index.php' ?></li>   <!-- textarea -->
  <li><?php include __DIR__.'/forms/file/index.php' ?></li>       <!-- ファイル添付（標準） -->
  <li><?php include __DIR__.'/forms/kz-file/index.php' ?></li>    <!-- kz-file -->
  <li><?php include __DIR__.'/forms/vue/index.php' ?></li>        <!-- Vue.JS -->
  <li><?php include __DIR__.'/forms/calendar/index.php' ?></li>   <!-- jQueryカレンダー -->
  <li><?php include __DIR__.'/forms/ajaxzip/index.php' ?></li>    <!-- AjaxZip -->
  <li><?php include __DIR__.'/forms/ckeditor/index.php' ?></lis=> <!-- CKEditor -->
  <li><?php include __DIR__.'/forms/recaptcha/index.php' ?></li>  <!-- reCAPTCHA -->
</ul>
</main>
</body>
</html>
