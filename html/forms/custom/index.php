<h2>custom</h2>
<form action="./forms/custom/confirm.php" method="post" id="custom" data-vd="./validy/validy.php?rules=custom">
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('custom') ?>">
  <table class="bordered">
    <tr>
      <th>午前中しか送信できない<sup>*</sup></th>
      <td>
        <?= __VALUED([date('H:i')]) ?>
        <input type="hidden" name="am_only">
        <div data-vd-error="am_only"></div>
      </td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
</form>
