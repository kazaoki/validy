<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-datepicker/1.12.1/i18n/datepicker-ja.min.js"></script>
<script>
    $(document).ready(function() {
        $("#datepicker").datepicker({
          dateFormat: "yy年m月d日", // 年月日 の形式
          changeMonth: true, // 月選択を有効化
          changeYear: true,  // 年選択を有効化
          yearRange: "c-10:c+10", // 現在の年 -10年 から +10年の範囲
          showButtonPanel: true, // 今日・クリアボタンを表示
          closeText: "閉じる", // 閉じるボタンのテキスト
          currentText: "今日", // 今日ボタンのテキスト
          monthNamesShort: ["1月", "2月", "3月", "4月", "5月", "6月", "7月", "8月", "9月", "10月", "11月", "12月"],
          dayNamesMin: ["日", "月", "火", "水", "木", "金", "土"],
          onSelect: function(dateText, inst) {
            $("#datepicker").form()[0].validy.valid('reserve_date')
          }
        });
        // 手動入力でも変更を検知
        $("#datepicker").on("change", function() {
          $("#datepicker").form()[0].validy.valid('reserve_date')
        });
      });
</script>
<h2>jQueryカレンダー</h2>
<form action="./forms/calendar/confirm.php" method="post" id="calendar"
  data-vd="./validy/validy.php?rules=calendar"
>
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('calendar') ?>">
  <table class="bordered">
    <tr>
      <th>予約日<sup>*</sup></th>
      <td>
        <input type="text" name="reserve_date" value="<?= __VALUED('reserve_date') ?>" id="datepicker" placeholder="日付を選択" data-vd-submit-only>
      </td>
    </tr>
  </table>
  <button>確認する &raquo;</button>
</form>
