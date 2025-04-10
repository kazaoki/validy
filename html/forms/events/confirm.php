<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form events</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>events</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>都道府県1<sup>*</sup></th>
          <td><?= __VALUED('pref') ?></td>
        </tr>
        <tr>
          <th>都道府県2<sup>*</sup></th>
          <td><?= __VALUED('pref2') ?></td>
        </tr>
        <tr>
          <th>都道府県3<sup>*</sup></th>
          <td><?= __VALUED('pref3') ?></td>
        </tr>
        <tr>
          <th>都道府県4<sup>*</sup></th>
          <td><?= __VALUED('pref4') ?></td>
        </tr>
      </table>
      <div data-vd-cloak>
        <button formaction="/#events">&laquo; 戻る</button>
        <button>送信する &raquo;</button>
      </div>
    </form>
  </li>
</ul>

</main>
</body>
</html>
