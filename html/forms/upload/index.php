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
    }
  </style>
</head>

<body>

  <main>
    <?php include __DIR__.'/../navi.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>test</h2>

    <form action="dump.php" method="post">
      <?php foreach(range(1,3) as $num) { ?>
      <div>
        <h3>User<?= $num ?></h3>
        <div>
          お名前：
          <input type="text" name="user[<?= $num ?>][onamae]">
        </div>
        <div>
          ライセンス：
          <select name="user[<?= $num ?>][licenses][]" multiple>
            <option value="">-</option>
            <option value="L1">L1</option>
            <option value="L2">L2</option>
            <option value="L3">L3</option>
          </select>
        </div>
        <div>
          郵便番号：
          <div data-validy-combine="user[<?= $num ?>][zip]">
            <input type="text" name="user[<?= $num ?>][zip1]"> -
            <input type="text" name="user[<?= $num ?>][zip2]">
          </div>
        </div>
        <?php } ?>
      </div>

    <button>送信</button>

    </form>

  </main>

</body>

</html>