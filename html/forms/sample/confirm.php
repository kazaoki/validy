<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form sample</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>総合サンプル</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>お名前<sup>*</sup></th>
          <td><?= __VALUED('onamae') ?></td>
        </tr>
        <tr>
          <th>お名前（フリガナ）<sup>*</sup></th>
          <td><?= __VALUED('onamae_kana') ?></td>
        </tr>
        <tr>
          <th>郵便番号<sup>*</sup></th>
          <td><?= __VALUED('zip1') ?> - <?= __VALUED('zip2') ?></td>
        </tr>
        <?php foreach(range(1, 2) as $index) { ?>
        <tr>
          <th>予定<?= $index ?><?php if(1===$index){ ?><sup>*</sup><?php } ?></th>
          <td>
            ・AM <?= __VALUED('schedules['.$index.'][AM]') ?><br>
            ・PM <?= __VALUED('schedules['.$index.'][PM]') ?><br>
          </td>
        </tr>
        <?php } ?>
      </table>
      <button formaction="/#sample">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
