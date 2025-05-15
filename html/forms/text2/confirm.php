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
          <th>テキスト<sup>*</sup></th>
          <td><?= __VALUED('text') ?></td>
        </tr>
        <tr>
          <th>テキストB<sup>*</sup></th>
          <td><?= __VALUED('text_b') ?></td>
        </tr>
        <tr>
          <th>特殊送信ボタン</th>
          <td><?= __VALUED('sp1') ?></td>
        </tr>
        <tr>
          <th>特殊送信ボタン2</th>
          <td><?= __VALUED('sp2') ?></td>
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
