<h2>events</h2>
<form action="./forms/events/confirm.php" method="post" id="events"
  data-vd="./validy/validy.php?rule=events"
>
  <p>複数発火テスト</p>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('events') ?>">
  <table class="bordered">
    <tr>
      <th>都道府県1<sup>*</sup></th>
      <td>
        <select name="pref">
          <option value="">選択必須！</option>
          <option value="青森県"<?= __SELECTED('pref', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= __SELECTED('pref', '岩手県') ?>>岩手県</option>
          <option value="秋田県"<?= __SELECTED('pref', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= __SELECTED('pref', '山形県') ?>>山形県</option>
          <option value="宮城県"<?= __SELECTED('pref', '宮城県') ?>>宮城県</option>
          <option value="福島県"<?= __SELECTED('pref', '福島県') ?>>福島県</option>
        </select>
      </td>
      <td class="note">初期イベント（change, blur）</td>
    </tr>
    <tr>
      <th>都道府県2<sup>*</sup></th>
      <td>
        <select name="pref2" data-vd-on="change">
          <option value="">選択必須！</option>
          <option value="青森県"<?= __SELECTED('pref2', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= __SELECTED('pref2', '岩手県') ?>>岩手県</option>
          <option value="秋田県"<?= __SELECTED('pref2', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= __SELECTED('pref2', '山形県') ?>>山形県</option>
          <option value="宮城県"<?= __SELECTED('pref2', '宮城県') ?>>宮城県</option>
          <option value="福島県"<?= __SELECTED('pref2', '福島県') ?>>福島県</option>
        </select>
      </td>
      <td class="note">カスタム（changeのみ）</td>
    </tr>
    <tr>
      <th>都道府県3<sup>*</sup></th>
      <td>
        <select name="pref3" data-vd-on="blur">
          <option value="">選択必須！</option>
          <option value="青森県"<?= __SELECTED('pref3', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= __SELECTED('pref3', '岩手県') ?>>岩手県</option>
          <option value="秋田県"<?= __SELECTED('pref3', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= __SELECTED('pref3', '山形県') ?>>山形県</option>
          <option value="宮城県"<?= __SELECTED('pref3', '宮城県') ?>>宮城県</option>
          <option value="福島県"<?= __SELECTED('pref3', '福島県') ?>>福島県</option>
        </select>
      </td>
      <td class="note">カスタム（blur のみ）</td>
    </tr>
    <tr>
      <th>都道府県4<sup>*</sup></th>
      <td>
        <select name="pref4" data-vd-on="keydown,contextmenu">
          <option value="">選択必須！</option>
          <option value="青森県"<?= __SELECTED('pref4', '青森県') ?>>青森県</option>
          <option value="岩手県"<?= __SELECTED('pref4', '岩手県') ?>>岩手県</option>
          <option value="秋田県"<?= __SELECTED('pref4', '秋田県') ?>>秋田県</option>
          <option value="山形県"<?= __SELECTED('pref4', '山形県') ?>>山形県</option>
          <option value="宮城県"<?= __SELECTED('pref4', '宮城県') ?>>宮城県</option>
          <option value="福島県"<?= __SELECTED('pref4', '福島県') ?>>福島県</option>
        </select>
      </td>
      <td class="note">カスタム（keydown, contextmenu）</td>
    </tr>
  </table>
  <button data-vd-cloak>確認する &raquo;</button>
</form>
