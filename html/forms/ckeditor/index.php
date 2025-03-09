<script src="/forms/ckeditor/ckeditor/ckeditor.js"></script>
<script src="/forms/ckeditor/ckeditor-load.js"></script>
<h2>CKEditor</h2>
<form action="./forms/ckeditor/confirm.php" method="post" id="ckeditor"
  data-vd="./validy/validy.php?rules=ckeditor"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('ckeditor') ?>">
  <table class="bordered">
    <tr>
      <th>お問い合わせ内容<sup>*</sup></th>
      <td>
        <textarea name="content" id="content" data-ckeditor="content" data-vd-submit-only><?= __VALUED('content') ?></textarea>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
