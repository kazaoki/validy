<?php require __DIR__.'/../assets/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="/assets/validy/validy.js"></script>
  <style type="text/css">
    form {
      .error, sup {
        color: red;
      }
      dl {
        display: grid;
        grid-template-columns: auto 1fr;
        input {
          padding: 5px;
          margin: 3px;
          font-size: 12pt;
        }
      }
    }
  </style>
</head>

<body>

  <main>
    <?php include __DIR__.'/../navi.php' ?>
    <?php # include __DIR__.'/../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <!-- <form action="confirm.php" method="post" data-validy="../assets/validy/validy.php?rules=normal"> -->
    <form action="confirm.php" method="post" data-validy="../assets/validy/validy.php?rules=normal" data-validy-with-image-size>
      <input type="hidden" name="_csrf" value="<?= \VD::create_csrf_token('normal') ?>">
      <div>
        お名前
        <input name="onamae" type="text" value="<?= VD('onamae') ?>">
      </div>
      <div>
        郵便番号
        <span data-validy-group="zip">
          <input name="zip1" type="text" value="<?= VD('zip1') ?>" size="3"> -
          <input name="zip2" type="text" value="<?= VD('zip2') ?>" size="3">
        </span>
      </div>
      <div>
        ワード
        <input name="words[4]" type="text" value="<?= VD('words[4]') ?>" size="5">
        <input name="words[5]" type="text" value="<?= VD('words[5]') ?>" size="5">
        <input name="words[6]" type="text" value="<?= VD('words[6]') ?>" size="5">
      </div>
      <div>
        ファイル添付<br>
        ・画像：<input name="photo" type="file" accept=".jpg,.jpeg,.png,.gif,.webp" multiple><br>
        ・ドキュメント：<input name="doc" type="file" accept=".doc,.docx,xls,xlsx,ppt,pptx,pdf" multiple><br>
      </div>
      <br>
      <button>確認する &raquo;</button>
    </form>

  </main>

</body>

</html>