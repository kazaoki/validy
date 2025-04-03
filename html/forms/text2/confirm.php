<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form text</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>text</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>お名前<sup>*</sup></th>
          <td><?= __VALUED('onamae') ?></td>
        </tr>
        <tr>
          <th>位置<sup>*</sup></th>
          <td>
            緯度：<?= __VALUED('position[lat]') ?><br>
            経度：<?= __VALUED('position[lng]') ?><br>
          </td>
        </tr>
        <tr>
          <th>追加メール先</th>
          <td>
            <!--
              追加1：<?= __VALUED('mail[0]') ?><br>
              追加2：<?= __VALUED('mail[1]') ?><br>
              追加3：<?= __VALUED('mail[2]') ?><br>
            -->
            <?= __VALUED('mail', '<br>', '・') ?><br>
            </td>
        </tr>
        <tr>
          <th>追加メール先B</th>
          <td>
            <?= __VALUED('mailB', '<br>', '・') ?><br>
            </td>
        </tr>
      </table>
      <div data-vd-cloak>
        <button formaction="/#text">&laquo; 戻る</button>
        <button>送信する &raquo;</button>
      </div>
    </form>
  </li>
</ul>

</main>
</body>
</html>
