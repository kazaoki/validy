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
    <?php include __DIR__.'/../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <form action="send.php" data-validy="/assets/validy/validy.php?rules=default" method="post">
      <input type="hidden" name="_csrf" value="<?= \VD::create_csrf_token('default') ?>">
      <dl>
        <dt>名前<sup>*</sup></dt>
        <dd><input type="text" name="onamae[1][AA]['AGE']['2']" value="<?= VD('onamae') ?>"></dd>
        <dt>年齢<sup>*</sup></dt>
        <dd><input type="text" name="age" value="<?= VD('age') ?>">才</dd>
        <dt>Eメール<sup>*</sup></dt>
        <dd><input type="text" name="email" value="<?= VD('email') ?>"></dd>
        <dt>郵便番号<sup>*</sup></dt>
        <dd data-validy>
          <input type="text" name="zip1" value="<?= VD('zip1') ?>" data-validy-group="zip"> -
          <input type="text" name="zip2" value="<?= VD('zip2') ?>" data-validy-group="zip">
        </dd>
      </dl>
      <button type="submit">送信</button>
    </form>

  </main>

</body>

</html>