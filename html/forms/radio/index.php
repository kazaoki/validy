<h2>radio</h2>
<form action="./forms/radio/confirm.php" method="post" id="radio" data-vd="./validy/validy.php?rules=radio">
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('radio') ?>">
  <small>
    <a href onclick="{
      const form = document.querySelector('form#radio');
      form.querySelectorAll('[name=gender]')[1].checked=true; // 女性にチェック
      form.validy.valid();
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
