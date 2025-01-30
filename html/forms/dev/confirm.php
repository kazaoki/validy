<?php require __DIR__.'/../../assets/validy/validy.php' ?>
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
    <?php include __DIR__.'/../../navi.php' ?>
    <?php include __DIR__.'/../../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <form action="send.php" method="post" data-validy>
      <?= __HIDDENS() ?>
      <table border="1">
        <tr>
          <th>名前</th>
          <td><?= __VALUED('onamae') ?></td>
        </tr>
          <th>郵便番号</th>
          <td><?= __VALUED('zip1') ?> - <?= __VALUED('zip2') ?></td>
        </tr>
        <tr>
          <th>ワード</th>
          <td>
            <?= __VALUED('words[4]') ?>
            <?= __VALUED('words[5]') ?>
            <?= __VALUED('words[6]') ?>
          </td>
        </tr>
      </table>
      <br>
      <button data-validy-back="./">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>

  </main>

</body>

</html>