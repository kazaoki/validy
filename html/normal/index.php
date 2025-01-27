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
        <dl>
          <dt>画像</dt><dd><input name="photo" type="file" accept=".jpg,.jpeg,.png,.gif,.webp" multiple></dd>
          <dt>ドキュメント</dt><dd><input name="doc" type="file" accept=".doc,.docx,xls,xlsx,ppt,pptx,pdf" multiple></dd>
        </dl>
      </div>
      <div>
        性別
        <label><input name="gender" type="radio" value="男性" size="5"<?= VD::checked('gender', '男性') ?>>男性</label>
        <label><input name="gender" type="radio" value="女性" size="5"<?= VD::checked('gender', '女性') ?>>女性</label>
        <label><input name="gender" type="radio" value="その他" size="5"<?= VD::checked('gender', 'その他') ?>>その他</label>
        <label><input name="gender" type="radio" value="未回答" size="5"<?= VD::checked('gender', '未回答') ?>>未回答</label>
      </div>
      <div>
        好きな色
        <label><input name="colors[]" type="checkbox" value="赤"<?= VD::checked('colors', '赤') ?>>赤</label>
        <label><input name="colors[]" type="checkbox" value="青"<?= VD::checked('colors', '青') ?>>青</label>
        <label><input name="colors[]" type="checkbox" value="黄"<?= VD::checked('colors', '黄') ?>>黄</label>
        <label><input name="colors[]" type="checkbox" value="白"<?= VD::checked('colors', '白') ?>>白</label>
      </div>
      <div>
        都道府県
        <select name="pref">
          <option value="">‐</option>
          <option value="青森県"<?= VD::checked('pref', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= VD::checked('pref', '岩手県') ?>>岩手県</option>
          <option value="宮城県"<?= VD::checked('pref', '宮城県') ?>>宮城県</option>
          <option value="秋田県"<?= VD::checked('pref', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= VD::checked('pref', '山形県') ?>>山形県</option>
          <option value="福島県"<?= VD::checked('pref', '福島県') ?>>福島県</option>
        </select>
      </div>
      <div>
        ライセンス
        <select name="license[]" multiple size="5">
          <option value="資格1"<?= VD::checked('license', '資格1') ?>>資格1</option>
          <option value="資格2"<?= VD::checked('license', '資格2') ?>>資格2</option>
          <option value="資格3"<?= VD::checked('license', '資格3') ?>>資格3</option>
          <option value="資格4"<?= VD::checked('license', '資格4') ?>>資格4</option>
          <option value="資格5"<?= VD::checked('license', '資格5') ?>>資格5</option>
        </select>
      </div>
      <div>
        問い合わせ内容
        <textarea name="message"><?= nl2br(VD('message')) ?></textarea>
      </div>
      <hr>
      <h3>ユーザーグループ１</h3>
      <div>
        <div>年齢：<input type="text" name="age[1]"></div>
        <div data-validy-group="tel[1]">電話番号：<input type="text" name="tel1[1]" size="4"> - <input type="text" name="tel2[1]" size="4"> - <input type="text" name="tel3[1]" size="4"></div>
      </div>
      <hr>
      <h3>ユーザーグループ２</h3>
      <div>
        <div>年齢：<input type="text" name="age[2]"></div>
        <div data-validy-group="tel[2]">電話番号：<input type="text" name="tel1[2]" size="4"> - <input type="text" name="tel2[2]" size="4"> - <input type="text" name="tel3[2]" size="4"></div>
      </div>
      <hr>
      <br>
      <button>確認する &raquo;</button>
      <hr>
      <div data-validy-error="custom_1"></div>
    </form>

  </main>

</body>

</html>