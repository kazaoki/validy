<?php require __DIR__.'/assets/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="./assets/validy/validy.js"></script>
  <style type="text/css">.error,sup{color:red}</style>
</head>

<body>

<main>
  <?php include __DIR__.'/navi.php' ?>
  <?php include __DIR__.'/debug.php' ?>
  <h1>Validy test</h1>
  <hr>
  <h2>開発用</h2>
  <form action="./send.php" method="post" id="app"
    data-validy="./assets/validy/validy.php?rules=dev-contact"
  >
    <?= \VD::hiddens($_FORM) ?>
    <dl>
      <dt><sup>*</sup>Name:</dt>
      <dd><?= \VD::h(@$_FORM['onamae']) ?></dd>
      <dt><sup>*</sup>Age:</dt>
      <dd><?= \VD::h(@$_FORM['age']) ?></dd>
      <dt><sup>*</sup>Gender:</dt>
      <dd><?= \VD::h(@$_FORM['gender']) ?></dd>
      <dt><sup>*</sup>Birthday:</dt>
      <dd><?= \VD::h(@$_FORM['birth_year']) ?>-<?= \VD::h(@$_FORM['birth_month']) ?>-<?= \VD::h(@$_FORM['birth_day']) ?></dd>
      <dt><sup>*</sup>Zip:</dt>
      <dd><?= \VD::h(@$_FORM['zip1']) ?>-<?= \VD::h(@$_FORM['zip2']) ?></dd>
      <dt>Tel:</dt>
      <dd><?= \VD::h(@$_FORM['tel']) ?></dd>
      <dt>Colors:</dt>
      <dd>
        <?php if(@$_POST['colors'] ) { ?>
        <?php foreach($_POST['colors'] as $color) { ?>
        <?= \VD::h($color) ?><br>
        <?php } ?>
        <?php } ?>
      </dd>
      <dt>Types:</dt>
      <dd>
        <?php if(@$_POST['types'] ) { ?>
        <?php foreach($_POST['types'] as $color) { ?>
        <?= \VD::h($color) ?><br>
        <?php } ?>
        <?php } ?>
      </dd>
      <?php foreach(range(1, 3) as $num) { ?>
      <dt><?php if(1===$num) { ?><sup>*</sup><?php } ?>Hope<?= $num ?>:</dt>
      <dd><?= \VD::h(@$_FORM["hope_year[{$num}]"]) ?>-<?= \VD::h(@$_FORM["hope_month[{$num}]"]) ?>-<?= \VD::h(@$_FORM["hope_day[{$num}]"]) ?></dd>
      <?php } ?>
    </dl>
    <button type="button" data-validy-back="./">back</button>
    <button>send</button>
  </form>

</main>

</body>
</html>
