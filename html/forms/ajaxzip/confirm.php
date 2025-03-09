<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form AjaxZip</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>AjaxZip</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>郵便番号<sup>*</sup></th>
          <td><?= __VALUED('zip') ?></td>
        </tr>
        <tr>
          <th>都道府県<sup>*</sup></th>
          <td><?= __VALUED('pref') ?></td>
        </tr>
        <tr>
          <th>市区町村・丁目等<sup>*</sup></th>
          <td><?= __VALUED('address1') ?></td>
        </tr>
        <tr>
          <th>建物名・部屋番号等</th>
          <td><?= __VALUED('address2') ?></td>
        </tr>
      </table>
      <button formaction="/#ajaxzip">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
