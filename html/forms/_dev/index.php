<?php require __DIR__.'/../../assets/validy/validy.php' ?>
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
      > div {
        padding: 5px;
        border-bottom: solid 1px #eee;
      }
      :not([name]).vd-ok {
        background: skyblue;
      }
      :not([name]).vd-valid {
        background: yellow;
      }
      :not([name]).vd-ng {
        background: pink;
      }
      &.vd-valid {
        background: yellow;
      }
    }
  </style>
</head>

<body>

  <main>
    <?php include __DIR__.'/../../navi.php' ?>
    <?php # include __DIR__.'/../../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <form action="confirm.php" method="post" data-validy="/assets/validy/validy.php?rules=dev" data-validy-with-image-size>
      <input type="hidden" name="_csrf" value="<?= \VD::create_csrf_token('dev') ?>">
      <div data-validy-state="onamae">
        お名前
        <input name="onamae" type="text" value="<?= __VALUED('onamae') ?>">
      </div>
      <div data-validy-state="zip">
        郵便番号
        <span data-validy-group="zip">
          <input name="zip1" type="text" value="<?= __VALUED('zip1') ?>" size="3"> -
          <input name="zip2" type="text" value="<?= __VALUED('zip2') ?>" size="3">
        </span>
      </div>
      <div>
        ワード
        <input name="words[4]" type="text" value="<?= __VALUED('words[4]') ?>" size="5">
        <input name="words[5]" type="text" value="<?= __VALUED('words[5]') ?>" size="5">
        <input name="words[6]" type="text" value="<?= __VALUED('words[6]') ?>" size="5">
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
        <label><input name="gender" type="radio" value="男性" size="5"<?= __CHECKED('gender', '男性') ?>>男性</label>
        <label><input name="gender" type="radio" value="女性" size="5"<?= __CHECKED('gender', '女性') ?>>女性</label>
        <label><input name="gender" type="radio" value="その他" size="5"<?= __CHECKED('gender', 'その他') ?>>その他</label>
        <label><input name="gender" type="radio" value="未回答" size="5"<?= __CHECKED('gender', '未回答') ?>>未回答</label>
      </div>
      <div>
        好きな色
        <label><input name="colors[]" type="checkbox" value="赤"<?= __CHECKED('colors', '赤') ?>>赤</label>
        <label><input name="colors[]" type="checkbox" value="青"<?= __CHECKED('colors', '青') ?>>青</label>
        <label><input name="colors[]" type="checkbox" value="黄"<?= __CHECKED('colors', '黄') ?>>黄</label>
        <label><input name="colors[]" type="checkbox" value="白"<?= __CHECKED('colors', '白') ?>>白</label>
      </div>
      <div>
        都道府県
        <select name="pref">
          <option value="">‐</option>
          <option value="青森県"<?= __SELECTED('pref', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= __SELECTED('pref', '岩手県') ?>>岩手県</option>
          <option value="宮城県"<?= __SELECTED('pref', '宮城県') ?>>宮城県</option>
          <option value="秋田県"<?= __SELECTED('pref', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= __SELECTED('pref', '山形県') ?>>山形県</option>
          <option value="福島県"<?= __SELECTED('pref', '福島県') ?>>福島県</option>
        </select>
      </div>
      <div>
        ライセンス
        <select name="license[]" multiple size="5">
          <option value="資格1"<?= __SELECTED('license', '資格1') ?>>資格1</option>
          <option value="資格2"<?= __SELECTED('license', '資格2') ?>>資格2</option>
          <option value="資格3"<?= __SELECTED('license', '資格3') ?>>資格3</option>
          <option value="資格4"<?= __SELECTED('license', '資格4') ?>>資格4</option>
          <option value="資格5"<?= __SELECTED('license', '資格5') ?>>資格5</option>
        </select>
      </div>
      <div>
        問い合わせ内容
        <textarea name="message"><?= __VALUED('message') ?></textarea>
      </div>
      <hr>
      <h3>ユーザーグループ１</h3>
      <div>
        <div>年齢：<input type="text" name="age[1]" value="<?= __VALUED('age[1]') ?>"></div>
        <div data-validy-group="tel[1]">
          電話番号：
          <input type="text" name="tel1[1]" size="4" value="<?= __VALUED('tel1[1]') ?>"> -
          <input type="text" name="tel2[1]" size="4" value="<?= __VALUED('tel2[1]') ?>"> -
          <input type="text" name="tel3[1]" size="4" value="<?= __VALUED('tel3[1]') ?>">
        </div>
      </div>
      <hr>
      <h3>ユーザーグループ２</h3>
      <div>
        <div>年齢：<input type="text" name="age[2]" value="<?= __VALUED('age[2]') ?>"></div>
        <div data-validy-group="tel[2]">
          電話番号：
          <input type="text" name="tel1[2]" size="4" value="<?= __VALUED('tel1[2]') ?>"> -
          <input type="text" name="tel2[2]" size="4" value="<?= __VALUED('tel2[2]') ?>"> -
          <input type="text" name="tel3[2]" size="4" value="<?= __VALUED('tel3[2]') ?>">
        </div>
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