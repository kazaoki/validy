# TODO

- [X] やっぱ、発火イベントは複数設定できるようにしたい。そしてselectはonchangeとonblurを基本としたい。
- [ ] `data-vd-xxx` -> `vd-xxx` と省略して書けるようにもする？
- [ ] $entry->xxxのようなデータを扱う場合、__VALUED()そのまま使えないので$_POSTにセットしないといけないけどそれもナンセンスなので、\VD::set_values($entry->to_array()) すると __VALUES()で使えるみたいなことしたいな。
- [ ] @$formdata['media'] のように `@`をつけないとエラーになる場合があるのをなんとかしたい。せめて全てのルールキーは null で初期セットしておけないか（いや、正しい反応だから、いいのかな・・）
- [x] data-vd-relay の実装。やっぱり連動させたい。groupとは違うので。
- [ ] reCAPTCHA v3 もサンプル実装しておきたい
- [x] `__SELECTED('birth_day', (string)$day)` とかなくていいように、比較は内部で文字列に変換して行う
- [ ] WordPressテンプレートで使用すると$_POST値が勝手にサニタイズかかるので wp_unslash() を行っているが、このテストを追加できないか
- [ ] 要素が存在しないがルールがある（カスタムルール）場合、ちゃんと結果がカスタムerrorに反映されるか
- [ ] デフォルト選択などできたらいいな。__SELECTED() 第三引数とかで。未選択と区別できるか工夫。
- [ ] PHP側でエラーがでるとそれ以降JSが実行できなくなるので、なんとかしたい。ボタンイベントもどすとか処理中スイッチリセットするとかだっけ？
- [ ] data-vd-show, data-vd-hide の実装。
  - [ ] data-vd-show="choice:その他" みたいな感じで?
  - [ ] test
- [ ] 巨大なテキストデータが送られないように、共通のセキュアバリデーションが必要かも。共通ルール定義も追加できるといいな
- [ ] validy.phpやルールphp側でエラーが発生した際のフロント側の対応（エラー通知
- [ ] ドキュメントの作成
- [ ] Validy側のデフォルトCSS用意しておく？


## 不要かも。要検討

- [ ] 対応するバリデーションルールが無いと vd-ok になるのはまずいのでは。エラー処理か、なにもしないか。
- [ ] バルーン型エラースタイル用意しててもいいかも
- [ ] VALIDY_WAIT_INTERVAL 使わなくても良い構成にしたいな。（時間的にwaitじゃなくて、複数Promiseを待つみたいにすれば効率的
- [ ] すべての要素標準で想定以上の長さのデータを受け付けないようにしたい。




## memo

<hr>
<?= 'ABCD123ｱｲｳｴﾝBanｂａｎばばﾊﾞﾊﾞパパ' ?><br>
<?= \VD::to_zen('ABCD123ｱｲｳｴﾝBanｂａｎばばﾊﾞﾊﾞパパ') ?><br>
<?= \VD::to_kana('ABCD123ｱｲｳｴﾝBanｂａｎばばﾊﾞﾊﾞパパ') ?><br>
<?= \VD::to_kata('ABCD123ｱｲｳｴﾝBanｂａｎばばﾊﾞﾊﾞパパ') ?><br>
2025-1-2 : <?= \VD::is_date('2025-1-2') ?'OK':'NG'?><br>
2025/1/2 : <?= \VD::is_date('2025/1/2') ?'OK':'NG'?><br>
2025年1月2日 : <?= \VD::is_date('2025年1月2日') ?'OK':'NG'?><br>
2025年2月28日 : <?= \VD::is_date('2025年2月28日') ?'OK':'NG'?><br>
2025年2月29日 : <?= \VD::is_date('2025年2月29日') ?'OK':'NG'?><br>
2025,2,28 : <?= \VD::is_date(2025,2,28) ?'OK':'NG'?><br>
2025,2,29 : <?= \VD::is_date(2025,2,29) ?'OK':'NG'?><br>
23:59:59 : <?= \VD::is_time('23:59:59') ?'OK':'NG'?><br>
23:59:60 : <?= \VD::is_time('23:59:60') ?'OK':'NG'?><br>
23,59,59 : <?= \VD::is_time(23,59,59) ?'OK':'NG'?><br>
23,59,60 : <?= \VD::is_time(23,59,60) ?'OK':'NG'?><br>
23時59分59秒 : <?= \VD::is_time('23時59分59秒') ?'OK':'NG'?><br>
23時59分60秒 : <?= \VD::is_time('23時59分60秒') ?'OK':'NG'?><br>
http://hoge.com : <?= \VD::is_url('http://hoge.com') ?'OK':'NG'?><br>
http://hoge,com : <?= \VD::is_url('http://hoge,com') ?'OK':'NG'?><br>
https://hoge.com.jp : <?= \VD::is_url('https://hoge.com.jp',1) ?'OK':'NG'?><br>
https://hoge.jp : <?= \VD::is_url('https://hoge.jp',1) ?'OK':'NG'?><br>
test@gmail.com : <?= \VD::is_email('test@gmail.com') ?'OK':'NG'?><br>
test@gmail,com : <?= \VD::is_email('test@gmail,com') ?'OK':'NG'?><br>
test@gmail.com.jp : <?= \VD::is_email('test@gmail.com.jp',1) ?'OK':'NG'?><br>
<hr>
