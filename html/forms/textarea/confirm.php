<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form textarea</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>textarea</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>コメント<sup>*</sup></th>
          <td>
            <?= nl2br(__VALUED('comment', '<br>', '・')) ?><br>
            （mb_strlen=<?= mb_strlen(__VALUED_RAW('comment')) ?>）<br>
            （mb_strlen=<?= mb_strlen($_POST['comment']) ?>）<br>
            <br>
            <?= str_replace("\n", '☹️', str_replace("\r", '🌜️', __VALUED_RAW('comment'))) ?><br>
            <?= str_replace("\n", '☹️', str_replace("\r", '🌜️', $_POST['comment'])) ?><br>
          </td>
        </tr>
      </table>
      <button formaction="/#textarea">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
