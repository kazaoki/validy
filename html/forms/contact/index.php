<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script src="https://ajaxzip3.github.io/ajaxzip3.js" charset="UTF-8"></script>
<script>
let validy;
window.addEventListener('DOMContentLoaded', function() {
  validy = document.querySelector('form#contact').validy;
  AjaxZip3.onSuccess = function() {
    validy.valid(['pref', 'address1', 'address2']);
  };
  function recaptchaCallback(response, a) {
    validy.valid('g-recaptcha-response');
  }
});
</script>
<h2>汎用お問い合わせ</h2>
<form action="./forms/contact/confirm.php" method="post" id="contact" data-vd="./validy/validy.php?rules=contact">
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('contact') ?>">
  <small>
    <a href onclick="{
      const form = document.querySelector('form#contact');
      form.querySelector('[name=\'about[]\'][value=サポートについて]').checked = 'true';
      form.querySelector('[name=\'about[]\'][value=その他]').checked = 'true';
      form.querySelector('[name=onamae]').value = '山田　一郎';
      form.querySelector('[name=onamae_kana]').value = 'ヤマダ　イチロウ';
      form.querySelector('[name=zip1]').value = '980';
      form.querySelector('[name=zip2]').value = '0001';
      form.querySelector('[name=pref]').value = '宮城県';
      form.querySelector('[name=address1]').value = 'AAAA';
      form.querySelector('[name=address2]').value = 'BBBB';
      form.querySelector('[name=gender][value=男性]').checked = true;
      form.querySelector('[name=age]').value = '55';
      form.querySelector('[name=tel]').value = '090-1111-2222';
      form.querySelector('[name=email]').value = 'test+ichirou@kazaoki.net';
      form.querySelector('[name=email2]').value = 'test+ichirou@kazaoki.net';
      form.querySelector('[name=content]').value = 'test1\ntest2\ntest3';
      form.querySelector('[name=agree]').checked = true;
      form.validy.valid();
      return false;
    }">&raquo; サンプルセット</a>
    　
    <a href onclick="{
      const form = document.querySelector('form#contact');
      form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>element.value='');
      form.reset();
      return false;
    }">&raquo; リセット</a>
  </small>
  <table class="bordered">
    <tr>
      <th>お問合せの種類<sup>*</sup></th>
      <td>
        <?php foreach([
          '製品について',
          'サービスについて',
          'サポートについて',
          'その他',
          'ご意見・ご要望',
        ] as $item) { ?>
        <div><label><input type="checkbox" name="about[]" value="<?= __H($item) ?>"<?= __CHECKED('about', $item) ?>><?= __H($item) ?></label></div>
        <?php } ?>
        <div data-vd-error="about"></div>
      </td>
    </tr>
    <tr>
      <th>お名前<sup>*</sup></th>
      <td>
        <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
      </td>
    </tr>
    <tr>
      <th>お名前（フリガナ）<sup>*</sup></th>
      <td>
        <input type="text" name="onamae_kana" value="<?= __VALUED('onamae_kana') ?>">
      </td>
    </tr>
    <tr>
      <th>住所<sup>*</sup></th>
      <td>
        <div data-vd-group="zip">
          〒
          <input type="text" name="zip1" value="<?= __VALUED('zip1') ?>" size="3" oninput="AjaxZip3.zip2addr('zip1', 'zip2', 'pref', 'address1', 'address2')"> -
          <input type="text" name="zip2" value="<?= __VALUED('zip2') ?>" size="4" oninput="AjaxZip3.zip2addr('zip1', 'zip2', 'pref', 'address1', 'address2')">
        </div>
        <div>
          都道府県：
          <select name="pref">
            <option value=""></option>
            <?php foreach([
              '北海道',
              '青森県', '岩手県', '宮城県', '秋田県', '山形県', '福島県',
              '東京都', '神奈川県', '埼玉県', '千葉県', '茨城県', '栃木県', '群馬県', '山梨県',
              '新潟県', '長野県', '富山県', '石川県', '福井県',
              '愛知県', '岐阜県', '静岡県', '三重県',
              '大阪府', '兵庫県', '京都府', '滋賀県', '奈良県','和歌山県',
              '鳥取県', '島根県', '岡山県', '広島県', '山口県',
              '徳島県', '香川県', '愛媛県', '高知県',
              '福岡県', '佐賀県', '長崎県', '熊本県', '大分県', '宮崎県', '鹿児島県',
              '沖縄県',
            ] as $pref) { ?>
            <option value="<?= $pref ?>" <?= __SELECTED('pref', $pref) ?>><?= $pref ?></option>
            <?php } ?>
          </select>
        </div>
        <div>市区町村・番地：<input type="text" name="address1" value="<?= __VALUED('address1') ?>"></div>
        <div>建物名・部屋番号等：<input type="text" name="address2" value="<?= __VALUED('address2') ?>"></div>
      </td>
    </tr>
    <tr>
      <th>性別</th>
      <td>
        <label><input type="radio" name="gender" value="男性"<?= __CHECKED('gender', '男性') ?>>男性</label>
        <label><input type="radio" name="gender" value="女性"<?= __CHECKED('gender', '女性') ?>>女性</label>
      </td>
    </tr>
    <tr>
      <th>年齢</th>
      <td>
        <input type="text" name="age" value="<?= __VALUED('age') ?>" size="2"> 歳
      </td>
    </tr>
    <tr>
      <th>電話番号<sup>*</sup></th>
      <td>
        <input type="text" name="tel" value="<?= __VALUED('tel') ?>">
      </td>
    </tr>
    <tr>
      <th>メールアドレス<sup>*</sup></th>
      <td>
        <input type="text" name="email" value="<?= __VALUED('email') ?>">
        <div data-vd-error="email"></div>
        <small>※確認のため上記と同じメールアドレスを再入力してください。</small><br>
        <input type="text" name="email2" value="<?= __VALUED('email2') ?>">
        <div data-vd-error="email2"></div>
      </td>
    </tr>
    <tr>
      <th>お問合せ内容<sup>*</sup></th>
      <td>
        <textarea name="content" rows="5"><?= __VALUED('content') ?></textarea>
      </td>
    </tr>
    <tr>
      <th>同意<sup>*</sup></th>
      <td>
        <label><input type="checkbox" name="agree" value="同意する"<?= __CHECKED('agree') ?>>同意する</label>
      </td>
    </tr>
  </table>
  <div data-vd-cloak>
    <!-- reCAPTCHA start -->
    <div id="recaptcha">
      <div class="g-recaptcha"
        data-sitekey="6LcWmiIaAAAAAPpn8TFZ5HLPY_Zec8gN-Gc-vYUH"
        data-callback="recaptchaCallback"
        data-expired-callback="recaptchaCallback"
      ></div>
    </div>
    <div data-vd-error="g-recaptcha-response"></div>
    <!-- reCAPTCHA end -->
    <button data-vd-cloak>確認する &raquo;</button>
  </div>
</form>
