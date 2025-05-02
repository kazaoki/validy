<h2>text2</h2>
<form action="./forms/text2/confirm.php" method="post" id="text2"
  data-vd="./validy/validy.php?rule=under/text2"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('text2') ?>">
  <table class="bordered">
    <tr>
      <th>テキスト<sup>*</sup></th>
      <td>
        <input type="text" name="text" value="<?= __VALUED('text') ?>">
      </td>
    </tr>
    <tr>
      <th>テキストB（$_POST直指定）<sup>*</sup></th>
      <td>
        <input type="text" name="text_b" value="<?= __VALUED([@$_POST['text_b']]) ?>">
      </td>
    </tr>
    <tr>
      <th>特殊送信ボタン（submitter）</th>
      <td>
        <input type="submit" name="draft" value="下書き保存" data-vd-cloak>
      </td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
  
</form>
