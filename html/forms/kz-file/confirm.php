<?php require __DIR__.'/../../validy/validy.php' ?>
<?php

global $formdata;

// 一時ファイルの移動
$uptmp_dir = '/tmp/uptemp/'.session_id();
if(!is_dir($uptmp_dir)) @mkdir($uptmp_dir, 0777, true);
if(@$_FILES['file1']['tmp_name']) {
  $tmpname = basename($_FILES['file1']['tmp_name']);
  if(move_uploaded_file($_FILES['file1']['tmp_name'], $uptmp_dir.'/'.$tmpname)) {
    $formdata['file1_temp'] = $tmpname;
    $formdata['file1_origin'] = $_FILES['file1']['name'];
  }
}
if(count((array)@$_FILES['files2']['tmp_name'])) {
  $formdata['files2_temp'] = [];
  foreach(@$_FILES['files2']['tmp_name'] as $index=>$tmp_name) {
    $tmpname = basename($tmp_name);
    if(move_uploaded_file($tmp_name, $uptmp_dir.'/'.$tmpname)) {
      $formdata['files2_temp'][] = $tmpname;
      $formdata['files2_origin'][] = $_FILES['files2']['name'][$index];
    }
  }
}
// \VD::update_formdata();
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
    <script type="module" src="/forms/kz-file/kz-file/mod.js"></script>
    <h2>kz-file</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>添付ファイル１（単数）<sup>*</sup></th>
          <td>
            <kz-file
              view
              theme="thumb"
              name="photo"
              ap="/forms/kz-file/kz-file/ap.php?config=photo"
              files="<?= __VALUED('photo') ?>"
            >
          </td>
        </tr>
        <tr>
          <th>添付ファイル２（複数）<sup>*</sup></th>
          <td>
            <kz-file
              view
              name="documents"
              ap="/forms/kz-file/kz-file/ap.php?config=documents"
              files="<?= __VALUED('documents') ?>"
            >
          </td>
        </tr>
      </table>
      <button formaction="/#file">&laquo; 戻る</button>
      <button>送信する &raquo;</button>
    </form>
  </li>
</ul>

</main>
</body>
</html>
