<?php require __DIR__.'/../../validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form 汎用お問い合わせ</title>
<script src="/validy/validy.js"></script>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<main>

<ul class="form-list">
  <li>
    <h2>汎用お問い合わせ</h2>
    <form action="./send.php" method="post">
      <?= __HIDDENS() ?>
      <table class="bordered">
        <tr>
          <th>お問い合わせの種類<sup>*</sup></th>
          <td><?= __VALUED('about', '<br>', '・') ?></td>
        </tr>
        <tr>
          <th>お名前<sup>*</sup></th>
          <td><?= __VALUED('onamae', '様') ?></td>
        </tr>
        <tr>
          <th>お名前（フリガナ）<sup>*</sup></th>
          <td><?= __VALUED('onamae_kana') ?></td>
        </tr>
        <tr>
          <th>住所<sup>*</sup></th>
          <td>
            〒<?= __VALUED('zip1') ?>-<?= __VALUED('zip2') ?><br>
            <?= __VALUED('pref') ?>
            <?= __VALUED('address1') ?>
            <?= __VALUED('address2') ?>
          </td>
        </tr>
        <tr>
          <th>性別</th>
          <td><?= __VALUED('gender') ?></td>
        </tr>
        <tr>
          <th>年齢</th>
          <td><?= __VALUED('age') ?> 歳</td>
        </tr>
        <tr>
          <th>電話番号<sup>*</sup></th>
          <td><?= __VALUED('tel') ?></td>
        </tr>
        <tr>
          <th>メールアドレス<sup>*</sup></th>
          <td><?= __VALUED('email') ?></td>
        </tr>
        <tr>
          <th>お問い合わせ内容<sup>*</sup></th>
          <td><?= nl2br(__VALUED('content')) ?></td>
        </tr>
        <tr>
          <th>同意<sup>*</sup></th>
          <td><?= __VALUED('agree') ?></td>
        </tr>
      </table>
      <div data-vd-cloak>
        <button formaction="/contact.php">&laquo; 戻る</button>
        <button>送信する &raquo;</button>
      </div>
    </form>
  </li>
</ul>

</main>
</body>
</html>
