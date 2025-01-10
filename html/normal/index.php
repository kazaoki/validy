<?php require __DIR__.'/../assets/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="/assets/validy/validy.js"></script>
  <style type="text/css">
    form {
      .error, sup {
        color: red;
      }
    }
  </style>
</head>

<body>

  <main>
    <?php include __DIR__.'/../navi.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <form action="send.php" data-validy="/assets/validy/validy.php?rules=default" method="post">
      <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token('contact') ?>">
      名前：<input type="text" name="name" value="<?= \VD::h(@$_FORM['name']) ?>">
      <button type="submit">送信</button>
    </form>

  </main>

</body>

</html>