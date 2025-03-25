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
      form.validy.valid();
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
