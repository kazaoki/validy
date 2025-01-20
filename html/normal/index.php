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

    <form action="send.php" data-validy="/assets/validy/validy.php?rules=normal" method="post">
      <input type="hidden" name="_csrf" value="<?= \VD::create_csrf_token('normal') ?>">
      <dl>
        <dt>名前<sup>*</sup></dt>
        <dd><input type="text" name="onamae" value="<?= VD('onamae') ?>"></dd>
        <dt>年齢<sup>*</sup></dt>
        <dd><input type="text" name="age" value="<?= VD('age') ?>">才</dd>
        <dt>Eメール<sup>*</sup></dt>
        <dd><input type="text" name="email" value="<?= VD('email') ?>"></dd>
        <dt>郵便番号<sup>*</sup></dt>
        <dd data-validy-state="zip">
          <input type="text" name="zip1" value="<?= VD('zip1') ?>" data-validy-group="zip"> -
          <input type="text" name="zip2" value="<?= VD('zip2') ?>" data-validy-group="zip">
        </dd>
        <dt>色１（グループ）</dt>
        <dd data-validy-state="colors">
          <label><input type="checkbox" name="colors[]" value="赤"<?= \VD::checked('赤', @$_POST['colors']) ?>" data-validy-group="colors">赤</label>
          <label><input type="checkbox" name="colors[]" value="青"<?= \VD::checked('青', @$_POST['colors']) ?>" data-validy-group="colors">青</label>
          <label><input type="checkbox" name="colors[]" value="黄"<?= \VD::checked('黄', @$_POST['colors']) ?>" data-validy-group="colors">黄</label>
        </dd>
        <dt>色２（グループなし）</dt>
        <dd data-validy-state="colors2[]">
          <label><input type="checkbox" name="colors2[]" value="緑"<?= \VD::checked('緑', @$_POST['colors2']) ?>">緑</label>
          <label><input type="checkbox" name="colors2[]" value="紫"<?= \VD::checked('紫', @$_POST['colors2']) ?>">紫</label>
          <label><input type="checkbox" name="colors2[]" value="茶"<?= \VD::checked('茶', @$_POST['colors2']) ?>">茶</label>
        </dd>
        <dt>memo</dt>
        <dd><input type="text" name="memo[1][AA]['AGE']['2']" value="<?= VD("memo[1][AA]['AGE']['2']") ?>"></dd>
      </dl>
      <button type="submit">送信</button>
    </form>

  </main>

</body>

</html>