<?php require __DIR__.'/../../assets/validy/validy.php';
// 最終バリデーション
require __DIR__.'/../../assets/validy/rules/dev.php';
$errors = \VD::validation();
if(array_keys($errors)) {
  http_response_code(400);
  echo 'Unexpected error occurred: '.implode(', ', array_keys($errors));
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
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
    <?php include __DIR__.'/../../navi.php' ?>
    <?php include __DIR__.'/../../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    Sent it!<br><br>

    <a href="./">戻る</a>

  </main>

</body>

</html>