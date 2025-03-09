<h2>reCAPTCHA</h2>
<form action="./forms/recaptcha/confirm.php" method="post" id="recaptcha" enctype="multipart/form-data"
  data-vd="./validy/validy.php?rules=recaptcha"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('recaptcha') ?>">
  <table class="bordered">
    <tr>
      <th>つまみ<sup>*</sup></th>
      <td>
        0 <input type="range" name="tsumami" min="0" max="100" step="10" value="50"> 100
      </td>
    </tr>
    <tr>
      <th>同意チェック<sup>*</sup></th>
      <td>
        <label><input type="checkbox"> 同意してね</label>
      </td>
    </tr>
    <tr>
      <th>reCAPTCHA<sup>*</sup></th>
      <td>
        RE
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
