<script type="module" src="/forms/kz-file/kz-file/mod.js"></script>
<h2>kz-file</h2>
<form action="./forms/kz-file/confirm.php" method="post" id="kz-file"
  data-vd="./validy/validy.php?rules=kz-file"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('kz-file') ?>">
  <table class="bordered">
    <tr>
      <th>写真<sup>*</sup></th>
      <td>
        <kz-file
          ap="/forms/kz-file/kz-file/ap.php?config=photo"
          theme="thumb"
          name="photo"
          files="<?= __VALUED('photo') ?>"
          accept="image/*"
          onchange="document.getElementById('kz-file').validy.valid('photo')"
        >写真を選ぶ</kz-file>
      </td>
    </tr>
    <tr>
      <th>資料（３つまで）</th>
      <td>
        <kz-file
          ap="/forms/kz-file/kz-file/ap.php?config=documents"
          name="documents"
          files="<?= __VALUED('documents') ?>"
          accept=".xls,.xlsx,.doc,.docx,.pdf"
          multiple="3"
          onchange="document.getElementById('kz-file').validy.valid('documents')"
        >資料を選ぶ</kz-file>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
