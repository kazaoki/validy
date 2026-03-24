<?php
require __DIR__.'/../../validy/validy.php';

// 一時ファイルの移動
$uptmp_dir = '/tmp/uptemp/'.session_id();
if(!is_dir($uptmp_dir)) @mkdir($uptmp_dir, 0777, true);
if(count((array)@$_FILES['file']['tmp_name'])) {
  // $_POST['file_tempname'] = [null]; // 1から始めたいので
  // $_POST['file_filename'] = [null]; // 1から始めたいので
  foreach(@$_FILES['file']['tmp_name'] as $index=>$tmp_name) {
    $tmpname = basename($tmp_name);
    if(move_uploaded_file($tmp_name, $uptmp_dir.'/'.$tmpname)) {
      $_POST['file_tempname'][$index] = $tmpname;
      $_POST['file_filename'][$index] = $_FILES['file']['name'][$index];
    }
  }
}
\VD::update($_POST)
?>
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
    <h2>Vue.JS</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>タイプ<sup>*</sup></th>
          <td><?= __VALUED('type') ?>人</td>
        </tr>
        <tr>
          <th>申し込み人数<sup>*</sup></th>
          <td><?= __VALUED('count') ?>人</td>
        </tr>
        <?php foreach(range(1, __VALUED('count')) as $num) { ?>
        <tr>
          <th>申込者<?= $num ?><?php if(1===(int)$num) { ?><sup>*</sup><?php } ?></th>
          <td>
            お名前：<?= __VALUED('onamae')[$num] ?: '(未入力)' ?><br>
            ファイル：<?= @__VALUED('file_filename')[$num]  ?: '(未選択)' ?><br>
          </td>
        </tr>
        <?php } ?>
      </table>
      <button formaction="/#vue">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
