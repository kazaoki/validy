<h2>text</h2>
<form action="./forms/text/confirm.php" method="post" id="text2"
  data-vd="./validy/validy.php?rule=under/text2"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('text') ?>">
  <table class="bordered">
    <tr>
      <th>テキスト<sup>*</sup></th>
      <td>
        <input type="text" name="text" value="<?= __VALUED('text') ?>">
      </td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
</form>
