<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form checkbox</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>checkbox</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>都道府県<sup>*</sup></th>
          <td><?= __VALUED('pref', '<br>', '・') ?></td>
        </tr>
        <tr>
          <th>取得免許<sup>*</sup></th>
          <td><?= __VALUED('license', '<br>', '・') ?></td>
        </tr>
      </table>
      <button formaction="/#checkbox">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
