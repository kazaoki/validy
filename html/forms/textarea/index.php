<h2>textarea</h2>
<form action="./forms/textarea/confirm.php" method="post" data-vd="./validy/validy.php?rules=textarea" id="textarea">
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('textarea') ?>">
  <small>
    <a href onclick="{
      const form = document.querySelector('form#textarea');
      form.querySelector('[name=comment]').value='      　　　　　　　☺️送信テストです。\n万が一受信された際は、お手数ですが破棄をお願いいたします。\ntest1\ntest2\ntest3\nてすと ﾃｽﾄ';
      form.validy.valid();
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
