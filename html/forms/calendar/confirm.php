<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form jQueryカレンダー</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>jQueryカレンダー</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>予約日<sup>*</sup></th>
          <td><?= __VALUED('reserve_date') ?></td>
        </tr>
      </table>
      <button formaction="/#calendar">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
