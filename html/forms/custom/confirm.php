<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form custom</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>custom</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>午前中しか送信できない<sup>*</sup></th>
          <td>
            <?= __VALUED([date('H:i')]) ?>
            <div data-vd-error="am_only"></div>
          </td>
        </tr>
      </table>
      <div data-vd-cloak>
        <button formaction="/#custom">&laquo; 戻る</button>
        <button>送信する &raquo;</button>
      </div>
    </form>
  </li>
</ul>

</main>
</body>
</html>
