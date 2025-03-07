<?php require __DIR__.'/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validy form test</title>
<link rel="stylesheet" href="./style.css">
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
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
          form.reset();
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
    <form action="./forms/text/confirm.php" method="post" id="text" data-vd="./validy/validy.php?rules=text">
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('text') ?>">
      <small>
        <a href onclick="{
          const form = document.querySelector('form#text');
          form.querySelector('[name=onamae]').value = '山田　一郎';
          form.querySelector('[name=\'position[lat]\']').value = '99.000';
          form.querySelector('[name=\'position[lng]\']').value = '111.222';
          form.querySelector('[name=\'mail[0]\']').value = 'AAA';
          form.querySelector('[name=\'mail[1]\']').value = 'BBB';
          form.querySelector('[name=\'mail[2]\']').value = 'CCC';
          form.querySelector('[name=\'mailB[]\']').value = 'DDD';
          form.validation();
          return false;
        }">&raquo; サンプルセット</a>
        　
        <a href onclick="{
          const form = document.querySelector('form#text');
          form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.value='');
          form.reset();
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
        <tr>
          <th>追加メール先<sup>*</sup><br><i class="withkey">配列キー</i></th>
          <td>
            追加1 <small>[0]</small>：<input type="text" name="mail[0]" value="<?= __VALUED('mail[0]') ?>"><br>
            追加2 <small>[1]</small>：<input type="text" name="mail[1]" value="<?= __VALUED('mail[1]') ?>"><br>
            追加3 <small>[2]</small>：<input type="text" name="mail[2]" value="<?= __VALUED('mail[2]') ?>"><br>
          </td>
        </tr>
        <tr>
          <th>追加メール先B<sup>*</sup><br><i class="withkey">配列キー</i></th>
          <td>
            追加1 <small>[]</small>：<input type="text" name="mailB[]" value="<?= __VALUED('mailB[0]') ?>"><br>
            追加2 <small>[]</small>：<input type="text" name="mailB[]" value="<?= __VALUED('mailB[1]') ?>"><br>
            追加3 <small>[]</small>：<input type="text" name="mailB[]" value="<?= __VALUED('mailB[2]') ?>"><br>
            <small>※空ブラケットはtextでの利用は非推奨</small>
            <div data-vd-error="mailB[]"></div>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- radio -->
  <li>
    <h2>radio</h2>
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
          form.reset();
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
          form.reset();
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
          <td class="note">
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
          <td class="note"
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
          form.reset();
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
          <td class="note">select</td>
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
          <td class="note">select multiple</td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- textarea -->
  <li>
    <h2>textarea</h2>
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
          form.reset();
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

  <!-- ファイル添付（標準） -->
  <li>
    <h2>ファイル添付（標準）</h2>
    <form action="./forms/file/confirm.php" method="post" id="file" enctype="multipart/form-data"
      data-vd="./validy/validy.php?rules=file"
    >
    <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('file') ?>">
      <table class="bordered">
        <tr>
          <th>添付ファイル１（単数）<sup>*</sup></th>
          <td>
            <input name="file1" type="file">
            <?php if(!\VD::is_empty(@$formdata['file1_temp'])) { ?>
            <input name="file1_temp" type="hidden" value="<?= __VALUED('file1_temp') ?>">
            <input name="file1_origin" type="hidden" value="<?= __VALUED('file1_origin') ?>">
            <div><small>（一時アップファイル：<?= __VALUED('file1_origin') ?> <code><?= __VALUED('file1_temp') ?></code>）</small></div>
            <?php } ?>
          </td>
          <td class="note">file</td>
        </tr>
        <tr>
          <th>添付ファイル２（複数）<sup>*</sup><br><i class="withkey">配列キー</i></th>
          <td>
            <input name="files2[]" type="file" multiple>
            <div><small>
              <?php if(!\VD::is_empty(@$formdata['files2_temp'])) { ?>
              （一時アップファイル：
              <?php foreach($formdata['files2_temp'] as $index=>$temp) { ?>
              <input name="files2_temp[]" type="hidden" value="<?= \VD::h($temp) ?>">
              <input name="files2_origin[]" type="hidden" value="<?= __VALUED('files2_origin')[$index] ?>">
              <?= __VALUED('files2_origin')[$index] ?> <code><?= \VD::h($temp) ?></code>
              <?php } ?>
              <?php } ?>
            </small></div>
          </td>
          <td class="note">file multiple</td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- kz-file -->
  <li>
    <script type="module" src="/forms/kz-file/kz-file/mod.js"></script>
    <h2>kz-file</h2>
    <form action="./forms/kz-file/confirm.php" method="post" id="kz-file"
      data-vd="./validy/validy.php?rules=kz-file"
    >
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('kz-file') ?>">
      <table class="bordered">
        <tr>
          <th>写真<sup>*</sup></th>
          <td>
            <kz-file
              ap="/forms/kz-file/kz-file/ap.php?config=photo"
              theme="thumb"
              name="photo"
              files="<?= __VALUED('photo') ?>"
              accept="image/*"
              onchange="document.getElementById('kz-file').validy.valid('photo')"
            >写真を選ぶ</kz-file>
          </td>
        </tr>
        <tr>
          <th>資料（３つまで）</th>
          <td>
            <kz-file
              ap="/forms/kz-file/kz-file/ap.php?config=documents"
              name="documents"
              files="<?= __VALUED('documents') ?>"
              accept=".xls,.xlsx,.doc,.docx,.pdf"
              multiple="3"
              onchange="document.getElementById('kz-file').validy.valid('documents')"
            >資料を選ぶ</kz-file>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- Vue.JS -->
  <li class="now">
    <script>
      window.addEventListener('DOMContentLoaded', ()=>{
        const { createApp } = Vue;
        createApp({
          data() {
            return {
              count: <?= __VALUED('count') ?: "''" ?>,
              onamae: <?= json_encode(__VALUED('onamae')) ?>,
              file_tempname: <?= json_encode(__VALUED('file_tempname')) ?>,
              file_filename: <?= json_encode(__VALUED('file_filename')) ?>,
            }
          },
        }).mount('#vue')
      });
    </script>
    <h2>Vue.JS</h2>
    <form action="./forms/vue/confirm.php" method="post" id="vue" enctype="multipart/form-data"
      data-vd="./validy/validy.php?rules=vue"
    >
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('vue') ?>">
      <table class="bordered">
        <tr>
          <th>申し込み人数<sup>*</sup></th>
          <td>
            <select v-model="count" name="count">
              <option value="">選択してください</option>
              <option value="1">1人</option>
              <option value="2">2人</option>
              <option value="3">3人</option>
              <option value="4">4人</option>
              <option value="5">5人</option>
            </select>
          </td>
        </tr>
        <tr v-for="num in Number(count)" :key="num">
          <th>申込者{{ num }}<sup v-if="1===num">*</sup></th>
          <td>
            <input type="text" :name="`onamae[${num}]`" :value="onamae[num]"><br>
            <div :data-vd-error="`onamae[${num}]`"></div>
            <input type="file" :name="`file[${num}]`"><br>
            <input type="hidden" :name="`file_tempname[${num}]`" :value="file_tempname[num]">
            <input type="hidden" :name="`file_filename[${num}]`" :value="file_filename[num]">
            <div><small>（一時アップファイル：{{file_filename[num]}} <code>{{file_tempname[num]}}</code>）</small></div>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- jQueryカレンダー -->
  <li>
    <h2>jQueryカレンダー</h2>
    <form action="./forms/calendar/confirm.php" method="post" id="calendar"
      data-vd="./validy/validy.php?rules=calendar"
    >
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('calendar') ?>">
      <table class="bordered">
        <tr>
          <th>準備中<sup>*</sup></th>
          <td>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

  <!-- AjaxZip -->
  <li>
    <h2>AjaxZip</h2>
    <form action="./forms/ajaxzip/confirm.php" method="post" id="ajaxzip"
      data-vd="./validy/validy.php?rules=ajaxzip"
    >
      <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('ajaxzip') ?>">
      <table class="bordered">
        <tr>
          <th>準備中<sup>*</sup></th>
          <td>
          </td>
        </tr>
      </table>
      <button>確認する &raquo;</button>
    </form>
  </li>

</ul>
</main>
</body>
</html>
