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
      form.validy.valid();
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
  <div data-vd-cloak>
    <button>確認する &raquo;</button>
  </div>
</form>
