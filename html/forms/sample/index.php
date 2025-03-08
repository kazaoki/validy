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
      form.querySelector('[name=onamae_kana]').value = 'ヤマダ　イチロウ';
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
    <tr data-vd-state="onamae_kana">
      <th>お名前（フリガナ）<sup>*</sup></th>
      <td>
        <input type="text" name="onamae_kana" value="<?= __VALUED('onamae_kana') ?>">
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
