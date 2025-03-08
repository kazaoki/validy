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
