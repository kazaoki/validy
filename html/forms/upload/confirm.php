<?php require __DIR__.'/../../validy/validy.php' ?>
<?php

// 実際のファイルアップロード処理など
// TODO: もうちょっとちゃんとした処理を書く
$formdata['file1_temp']     = 'aaa.jpg';
$formdata['files2_temp'][0] = 'bbb.png';
$formdata['files2_temp'][1] = 'ccc.png';
$formdata['files2_temp'][2] = 'ddd.jpg';

?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form ファイル添付</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>ファイル添付</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>添付ファイル１（単数）<sup>*</sup></th>
          <td><?= __VALUED('file1', '<br>', '・') ?></td>
        </tr>
        <tr>
          <th>添付ファイル２（複数）<sup>*</sup></th>
          <td><?= __VALUED('files2', '<br>', '・') ?></td>
        </tr>
      </table>
      <button formaction="/#upload">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
