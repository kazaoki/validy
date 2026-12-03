<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
function recaptchaCallback(response, a) {
  const validy = document.querySelector('form#recaptcha').validy;
  validy.valid('g-recaptcha-response');
}
</script>
<h2>reCAPTCHA</h2>
<form action="./forms/recaptcha/confirm.php" method="post" id="recaptcha" enctype="multipart/form-data"
  data-vd="./validy/validy.php?rules=recaptcha"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('recaptcha') ?>">
  <table class="bordered">
    <tr>
      <th>同意チェック<sup>*</sup></th>
      <td>
        <label><input type="checkbox" name="agree" value="同意する"<?= __CHECKED('agree', '同意する') ?>> 同意する</label>
      </td>
    </tr>
    <tr>
      <th>reCAPTCHA v2<sup>*</sup></th>
      <td>
        <!-- reCAPTCHA start -->
        <div id="recaptcha">
          <div class="g-recaptcha"
            data-sitekey="6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI"
            data-callback="recaptchaCallback"
            data-expired-callback="recaptchaCallback"
          ></div>
        </div>
        <div data-vd-error="g-recaptcha-response"></div>
        <!-- reCAPTCHA end -->
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
