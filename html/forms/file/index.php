<h2>ファイル添付（標準）</h2>
<form action="./forms/file/confirm.php" method="post" id="file" enctype="multipart/form-data"
  data-vd="./validy/validy.php?rules=file"
>
<input type="hidden" name="_csrf" value="<?= __CSRF_GEN('file') ?>">
  <table class="bordered">
    <tr>
      <th>添付ファイル１（単数）<sup>*</sup></th>
      <td>
        <input name="file1" type="file">
        <?php if(!\VD::is_empty(@$formdata['file1_temp'])) { ?>
        <input name="file1_temp" type="hidden" value="<?= __VALUED('file1_temp') ?>">
        <input name="file1_origin" type="hidden" value="<?= __VALUED('file1_origin') ?>">
        <div><small>（一時アップファイル：<?= __VALUED('file1_origin') ?> <code><?= __VALUED('file1_temp') ?></code>）</small></div>
        <?php } ?>
      </td>
      <td class="note">file</td>
    </tr>
    <tr>
      <th>添付ファイル２（複数）<sup>*</sup><br><i class="withkey">配列キー</i></th>
      <td>
        <input name="files2[]" type="file" multiple>
        <div><small>
          <?php if(!\VD::is_empty(@$formdata['files2_temp'])) { ?>
          （一時アップファイル：
          <?php foreach($formdata['files2_temp'] as $index=>$temp) { ?>
          <input name="files2_temp[]" type="hidden" value="<?= \VD::h($temp) ?>">
          <input name="files2_origin[]" type="hidden" value="<?= __VALUED('files2_origin')[$index] ?>">
          <?= __VALUED('files2_origin')[$index] ?> <code><?= \VD::h($temp) ?></code>
          <?php } ?>
          <?php } ?>
        </small></div>
      </td>
      <td class="note">file multiple</td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
