<h2>jQueryカレンダー</h2>
<form action="./forms/calendar/confirm.php" method="post" id="calendar"
  data-vd="./validy/validy.php?rules=calendar"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('calendar') ?>">
  <table class="bordered">
    <tr>
      <th>準備中<sup>*</sup></th>
      <td>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
