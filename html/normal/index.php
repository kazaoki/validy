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

    <form action="send.php" data-validy="../assets/validy/validy.php?rules=normal">
      <input type="hidden" name="_csrf" value="<?= \VD::create_csrf_token('normal') ?>">
      <div>
        お名前
        <input name="onamae" type="text" value="<?= VD('onamae') ?>">
      </div>
      <div>
        郵便番号
        <span data-validy-use="zip">
          <input name="zip1" type="text" value="<?= VD('zip1') ?>" size="3"> -
          <input name="zip2" type="text" value="<?= VD('zip2') ?>" size="3">
        </span>
      </div>
      <div data-validy-use="words">
        ワード
        <input name="words[1]" type="text" value="<?= VD('words[1]') ?>" size="5">
        <input name="words[2]" type="text" value="<?= VD('words[2]') ?>" size="5">
        <input name="words[3]" type="text" value="<?= VD('words[3]') ?>" size="5">
      </div>
      <button>送信</button>
    </form>

  </main>

</body>

</html>