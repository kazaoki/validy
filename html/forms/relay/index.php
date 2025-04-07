<h2>relay</h2>
<form action="./forms/relay/confirm.php" method="post" id="relay"
  data-vd="./validy/validy.php?rule=relay"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('relay') ?>">
  <table class="bordered">
    <tr>
      <th>知った媒体<sup>*</sup></th>
      <td>
        <label><input type="checkbox" name="media[]" value="ちらし"<?= __CHECKED('media', 'ちらし') ?>> ちらし</label><br>
        <label><input type="checkbox" name="media[]" value="ウェブ"<?= __CHECKED('media', 'ウェブ') ?>> ウェブ</label><br>
        <label><input type="checkbox" name="media[]" value="知り合い"<?= __CHECKED('media', '知り合い') ?>> 知り合い</label><br>
        <label><input type="checkbox" name="media[]" value="その他"<?= __CHECKED('media', 'その他') ?> data-vd-relay="media_etc"> その他</label><br>
      </td>
    </tr>
    <tr>
      <th>その他入力<sup>(*)</sup></th>
      <td>
        <small>※「その他」選択時のみ入力必須</small><br>
        <input type="text" name="media_etc" value="<?= __VALUED('media_etc') ?>">
      </td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
</form>
