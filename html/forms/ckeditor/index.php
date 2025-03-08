<h2>CKEditor</h2>
<form action="./forms/ckeditor/confirm.php" method="post" id="ckeditor"
  data-vd="./validy/validy.php?rules=ckeditor"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('ckeditor') ?>">
  <table class="bordered">
    <tr>
      <th>準備中<sup>*</sup></th>
      <td>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
