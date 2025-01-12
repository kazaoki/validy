<?php require __DIR__.'/../assets/validy/validy.php' ?>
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
    <?php include __DIR__.'/../navi.php' ?>
    <?php include __DIR__.'/../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>Vueフォーム</h2>

    <form action="./" method="post">
      <?= \VD::hiddens($_FORM) ?>
      <table border="1">
        <tr>
          <th>参加者</th>
          <td>
            <?php foreach($_POST['join_name'] as $key=>$value) { ?>
            <?= \VD::h($key) ?>. <?= \VD::h($value) ?><br>
            <?php } ?>
          </td>
        </tr>
      </table>
      <br>
      <button type="submit">戻る</button>
    </form>

  </main>

</body>

</html>