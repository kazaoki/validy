<script src="https://ajaxzip3.github.io/ajaxzip3.js" charset="UTF-8"></script>
<script>
// AjaxZip3が成功した後にバリデーション実行
AjaxZip3.onSuccess = function() {
  const validy = document.getElementById('ajaxzip').validy;
  validy.valid('pref');
  validy.valid('address1');
  validy.valid('address2');
};
</script>
<h2>AjaxZip</h2>
<form action="./forms/ajaxzip/confirm.php" method="post" id="ajaxzip"
  data-vd="./validy/validy.php?rules=ajaxzip"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('ajaxzip') ?>">
  <table class="bordered">
    <tr>
      <th>郵便番号<sup>*</sup></th>
      <td>
        <input type="text" name="zip" value="<?= __VALUED('zip') ?>" oninput="
          AjaxZip3.zip2addr('zip', '', 'pref', 'address1', 'address2');
        ">
      </td>
    </tr>
    <tr>
      <th>都道府県<sup>*</sup></th>
      <td>
        <input type="text" name="pref" value="<?= __VALUED('pref') ?>">
      </td>
    </tr>
    <tr>
      <th>市区町村・丁目等<sup>*</sup></th>
      <td>
        <input type="text" name="address1" value="<?= __VALUED('address1') ?>">
      </td>
    </tr>
    <tr>
      <th>建物名・部屋番号等</th>
      <td>
        <input type="text" name="address2" value="<?= __VALUED('address2') ?>">
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
