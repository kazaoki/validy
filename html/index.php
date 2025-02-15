<?php require __DIR__.'/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form test</title>
<link rel="stylesheet" href="./style.css">
<script src="/validy/validy.js"></script>
</head>
<body>
<main>
<ul class="form-list">

  <!-- 総合サンプル -->
  <li>
    <h2>総合サンプル</h2>
    <p>
      開発用色々
    </p>
    <form action="./forms/sample/confirm.php" method="post" id="sample"
      data-vd="./validy/validy.php?rules=sample"
      data-vd-hook-updated="data=>document.querySelector('#zentai-error').classList.toggle('has-error', Object.keys(data.errors).length)"
    >
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('sample') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#sample');
          form.querySelector('[name=onamae]').value = '山田　一郎';
          form.querySelector('[name=zip1]').value = '980';
          form.querySelector('[name=zip2]').value = '0001';
          form.querySelector('[name=\'schedules[1][AM]\']').value = '10:15';
          form.querySelector('[name=\'schedules[1][PM]\']').value = '13:30';
          form.querySelector('[name=\'schedules[2][AM]\']').value = '09:50';
          form.querySelector('[name=\'schedules[2][PM]\']').value = '18:00';
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#sample');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.value='');
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr data-vd-state="onamae">
          <th>お名前<sup>*</sup></th>
          <td>
            <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
          </td>
        </tr>
        <tr>
          <th>郵便番号<sup>*</sup><br><i class="group">グループ</i></th>
          <td data-vd-group="zip">
            <input type="text" name="zip1" value="<?= __VALUED('zip1') ?>" size="3"> -
            <input type="text" name="zip2" value="<?= __VALUED('zip2') ?>" size="4">
          </td>
        </tr>
        <?php foreach(range(1, 2) as $index) { ?>
        <tr>
          <th>予定<?= $index ?><?php if(1===$index){ ?><sup>*</sup><?php } ?><br><i class="withkey">配列キー</i></th>
          <td>
            ・AM <input type="time" name="schedules[<?= $index ?>][AM]" value="<?= __VALUED('schedules['.$index.'][AM]') ?>"><br>
            <div data-vd-error="schedules[<?= $index ?>][AM]"></div>
            ・PM <input type="time" name="schedules[<?= $index ?>][PM]" value="<?= __VALUED('schedules['.$index.'][PM]') ?>"><br>
            <div data-vd-error="schedules[<?= $index ?>][PM]"></div>
          </td>
        </tr>
        <?php } ?>
      </table>
      <div id="zentai-error">エラーが残ってます。</div>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- text -->
  <li>
    <h2>text</h2>
    <p>
      通常の text 入力。
    </p>
    <form action="./forms/text/confirm.php" method="post" id="text" data-vd="./validy/validy.php?rules=text">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('text') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#text');
          form.querySelector('[name=onamae]').value = '山田　一郎';
          form.querySelector('[name=\'position[lat]\']').value = '99.000';
          form.querySelector('[name=\'position[lng]\']').value = '111.222';
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#text');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.value='');
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr>
          <th>お名前<sup>*</sup></th>
          <td>
            <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
          </td>
        </tr>
        <tr>
          <th>位置<sup>*</sup><br><i class="withkey">配列キー</i></th>
          <td>
            緯度 <small>[lat]</small>：<input type="text" name="position[lat]" value="<?= __VALUED('position[lat]') ?>" size="7"><br>
            経度 <small>[lng]</small>：<input type="text" name="position[lng]" value="<?= __VALUED('position[lng]') ?>" size="7">
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- radio -->
  <li>
    <h2>radio</h2>
    <p>
      通常の radio 入力。
    </p>
    <form action="./forms/radio/confirm.php" method="post" id="radio" data-vd="./validy/validy.php?rules=radio">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('radio') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#radio');
          form.querySelectorAll('[name=gender]')[1].checked=true; // 女性にチェック
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#radio');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.checked=false);
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr data-vd-state="gender">
          <th>性別<sup>*</sup></th>
          <td>
            <label><input type="radio" name="gender" value="男性"<?= __CHECKED('gender', '男性') ?>>男性</label>
            <label><input type="radio" name="gender" value="女性"<?= __CHECKED('gender', '女性') ?>>女性</label>
            <label><input type="radio" name="gender" value="その他"<?= __CHECKED('gender', 'その他') ?>>その他</label>
            <label><input type="radio" name="gender" value="未回答"<?= __CHECKED('gender', '未回答') ?>>未回答</label>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- checkbox -->
  <li>
    <h2>checkbox</h2>
    <p>
      通常の checkbox 選択。
    </p>
    <form action="./forms/checkbox/confirm.php" method="post" data-vd="./validy/validy.php?rules=checkbox" id="checkbox">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('checkbox') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#checkbox');
          // A
          form.querySelectorAll('[name=colors_A]')[0].checked=true;
          form.querySelectorAll('[name=colors_A]')[1].checked=true;
          form.querySelectorAll('[name=colors_A]')[2].checked=true;
          form.querySelectorAll('[name=colors_A]')[3].checked=true;
          form.querySelectorAll('[name=colors_A]')[4].checked=true;
          // B
          form.querySelectorAll('[name^=colors_B]')[0].checked=true;
          form.querySelectorAll('[name^=colors_B]')[1].checked=true;
          form.querySelectorAll('[name^=colors_B]')[2].checked=true;
          form.querySelectorAll('[name^=colors_B]')[3].checked=true;
          form.querySelectorAll('[name^=colors_B]')[4].checked=true;
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#checkbox');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.checked=false);
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr data-vd-state="colors_A">
          <th>好きな色<sup>*</sup> <code>name="colors_A"</code></th>
          <td>
            <label><input type="checkbox" name="colors_A" value="赤"<?= __CHECKED('colors_A', '赤') ?>>赤</label>
            <label><input type="checkbox" name="colors_A" value="青"<?= __CHECKED('colors_A', '青') ?>>青</label>
            <label><input type="checkbox" name="colors_A" value="黄"<?= __CHECKED('colors_A', '黄') ?>>黄</label>
            <label><input type="checkbox" name="colors_A" value="紫"<?= __CHECKED('colors_A', '紫') ?>>紫</label>
            <label><input type="checkbox" name="colors_A" value="その他"<?= __CHECKED('colors_A', 'その他') ?>>その他</label>
            <label><input type="checkbox" name="colors_A" value="未回答"<?= __CHECKED('colors_A', '未回答') ?>>未回答</label>
          </td>
          <td class="note-cell">
            name に <code>[]</code> が無いので<red>最後の要素しかPHPに渡らない</red>。
          </td>
        </tr>
        <tr data-vd-state="colors_B">
          <th>好きな色<sup>*</sup> <code>name="colors_B[]"</code><br><i class="withkey">配列キー</i></th>
          <td>
            <label><input type="checkbox" name="colors_B[]" value="赤"<?= __CHECKED('colors_B', '赤') ?>>赤</label>
            <label><input type="checkbox" name="colors_B[]" value="青"<?= __CHECKED('colors_B', '青') ?>>青</label>
            <label><input type="checkbox" name="colors_B[]" value="黄"<?= __CHECKED('colors_B', '黄') ?>>黄</label>
            <label><input type="checkbox" name="colors_B[]" value="紫"<?= __CHECKED('colors_B', '紫') ?>>紫</label>
            <label><input type="checkbox" name="colors_B[]" value="その他"<?= __CHECKED('colors_B', 'その他') ?>>その他</label>
            <label><input type="checkbox" name="colors_B[]" value="未回答"<?= __CHECKED('colors_B', '未回答') ?>>未回答</label>
          </td>
          <td class="note-cell"
            キーなし添字の場合は、<br>
            <code>__CHECKED('colors_B<red>[]</red>', '赤')</code> ではなく<br>
            <code>__CHECKED('colors_B', '赤')</code> とすると良。オート採番なので。
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- select -->
  <li>
    <h2>select</h2>
    <p>
      通常の select 選択。
    </p>
    <form action="./forms/select/confirm.php" method="post" data-vd="./validy/validy.php?rules=select" id="select">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('select') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#select');
          form.querySelector('[name=pref]').value='宮城県';
          form.querySelector('[name=\'license[]\'] option[value=資格1]').selected=false;
          form.querySelector('[name=\'license[]\'] option[value=資格2]').selected=false;
          form.querySelector('[name=\'license[]\'] option[value=資格3]').selected=true;
          form.querySelector('[name=\'license[]\'] option[value=資格4]').selected=true;
          form.querySelector('[name=\'license[]\'] option[value=資格5]').selected=true;
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#select');
          form.querySelectorAll('[name]:not([type=hidden]), option').forEach(element=>element.selected=false);
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr data-vd-state="pref">
          <th>都道府県<sup>*</sup></th>
          <td>
            <select name="pref">
              <option value="">‐</option>
              <option value="青森県"<?= __SELECTED('pref', '青森県') ?>>青森県</option>
              <option value="岩手県"<?= __SELECTED('pref', '岩手県') ?>>岩手県</option>
              <option value="宮城県"<?= __SELECTED('pref', '宮城県') ?>>宮城県</option>
              <option value="秋田県"<?= __SELECTED('pref', '秋田県') ?>>秋田県</option>
              <option value="山形県"<?= __SELECTED('pref', '山形県') ?>>山形県</option>
              <option value="福島県"<?= __SELECTED('pref', '福島県') ?>>福島県</option>
            </select>
          </td>
        </tr>
        <tr data-vd-state="license">
          <th>取得免許<sup>*</sup></th>
          <td>
            <select name="license[]" multiple size="5">
              <option value="資格1"<?= __SELECTED('license', '資格1') ?>>資格1</option>
              <option value="資格2"<?= __SELECTED('license', '資格2') ?>>資格2</option>
              <option value="資格3"<?= __SELECTED('license', '資格3') ?>>資格3</option>
              <option value="資格4"<?= __SELECTED('license', '資格4') ?>>資格4</option>
              <option value="資格5"<?= __SELECTED('license', '資格5') ?>>資格5</option>
            </select>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- textarea -->
  <li>
    <h2>textarea</h2>
    <p>
      通常の textarea 選択。
    </p>
    <form action="./forms/textarea/confirm.php" method="post" data-vd="./validy/validy.php?rules=textarea" id="textarea">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('textarea') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#textarea');
          form.querySelector('[name=comment]').value='      　　　　　　　☺️送信テストです。\n万が一受信された際は、お手数ですが破棄をお願いいたします。\ntest1\ntest2\ntest3\nてすと ﾃｽﾄ';
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#textarea');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.value='');
          form.validation();
          return false;
        }">&raquo; リセット</a>
      </small>
      <table class="bordered">
        <tr data-vd-state="comment">
          <th>コメント<sup>*</sup></th>
          <td>
            <textarea name="comment" rows="10"><?= __VALUED('comment') ?></textarea>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>






  </ul></main></body></html><?php exit ?>










<!--








<h1>Validy test</h1>
    <hr>
    <h2>標準フォーム</h2>

    <form action="confirm.php" method="post" data-validy="/validy/validy.php?rules=dev" data-validy-with-image-size>
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('dev') ?>">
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
-->

</ul>
</main>
</body>
</html>
