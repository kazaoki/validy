<?php require __DIR__ . '/assets/validon/validon.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="./assets/validon/validon.js"></script>
  <script type="module">
    import * as Vue from 'https://cdn.jsdelivr.net/npm/vue@3.2/dist/vue.esm-browser.js';
    Vue.createApp({
      data() {
        return {
          age_list: [10, 20, 30, 40, 50, 60, 70, 80, 90],
          hopes: 3,
        };
      },
    }).mount('#app');
  </script>
  <style type="text/css">.error,sup{color:red}</style>
</head>

<body>

<main>

<h1>validon2 test</h1>

<h2>Contact</h2>
<form action="./send.php" method="post" id="app"
  data-validon="./assets/validon/validon.php?type=contact"
>
<?= VD::hiddens($_FORM) ?>
<dl>
  <dt><sup>*</sup>Name:</dt>
  <dd><?= VD::h(@$_FORM['onamae']) ?></dd>
  <dt><sup>*</sup>Age:</dt>
  <dd><?= VD::h(@$_FORM['age']) ?></dd>
  <dt><sup>*</sup>Gender:</dt>
  <dd><?= VD::h(@$_FORM['gender']) ?></dd>
  <dt><sup>*</sup>Birthday:</dt>
  <dd><?= VD::h(@$_FORM['birth_year']) ?>-<?= VD::h(@$_FORM['birth_month']) ?>-<?= VD::h(@$_FORM['birth_day']) ?></dd>
  <dt><sup>*</sup>Zip:</dt>
  <dd><?= VD::h(@$_FORM['zip1']) ?>-<?= VD::h(@$_FORM['zip2']) ?></dd>
  <dt>Tel:</dt>
  <dd><?= VD::h(@$_FORM['tel']) ?></dd>
  <?php foreach(range(1, 3) as $num) { ?>
  <dt><?php if(1===$num) { ?><sup>*</sup><?php } ?>Hope<?= $num ?>:</dt>
  <dd><?= VD::h(@$_FORM["hope_year[{$num}]"]) ?>-<?= VD::h(@$_FORM["hope_month[{$num}]"]) ?>-<?= VD::h(@$_FORM["hope_day[{$num}]"]) ?></dd>
  <?php } ?>
</dl>
<button type="button" onclick="validon_back('./')">back</button>
<button>send</button>
</form>
<hr>

<h2>Reminder</h2>
<form action="./confirm2.php" id="app2"
  data-validon="./assets/validon/validon.php?type=reminder"
>
<dl>
  <dt>Email:</dt>
  <dd><?= VD::h(@$_FORM['email']) ?></dd>
</dl>
<button>send</button>
</form>

</main>

</body>
</html>
