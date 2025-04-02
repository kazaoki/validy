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
      form.validy.valid();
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
    <tr>
      <th>test</th>
      <td>
        <input type="text" name="test" value="<?= __VALUED('test') ?>">
      </td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
</form>
