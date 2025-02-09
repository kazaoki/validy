# TODO

- [ ] PHP側でエラーがでるとそれ以降JSが実行できなくなるので、なんとかしたい。ボタンイベントもどすとか処理中スイッチリセットするとかだっけ？
- [ ] CSRF系関数の調整
    > create_csrf_token -> csrf_generate
    > check_csrf_token -> csrf_auth
    > clear_csrf_token -> csrf_clear
    > 及びエイリアス関数の用意
    > \VD::csrf_generate('aaa') => __CSRF_GEN('aaa')
    > \VD::csrf_auth('aaa') => __CSRF_AUTH('aaa')
    > \VD::csrf_clear('aaa') => __CSRF_CLEAR('aaa')
- [ ] data-validy-cloak 実装
- [ ] PHP5.5で動くように調整
- [ ] 各種フォームの用意
  - [ ] お問い合わせ
  - [ ] Vue利用
  - [ ] 標準アップローダ
  - [ ] ライブラリとの連動
    - [ ] kz-fileアップローダ
    - [ ] jQueryカレンダープラグインとの連動
    - [ ] AjaxZipとの連動
  - [ ] test
- [ ] 巨大なテキストデータが送られないように、共通のセキュアバリデーションが必要かも。共通ルール定義も追加できるといいな

- [ ] kz-fileを使ったフォームサンプル用意
- [ ] kz-fileを使わない <input type="file"> の対応
- [ ] CKEditorとの入力欄連動
- [ ] checkboxのテスト
- [ ] Reminderフォームの方、実装
- [ ] validy.phpやルールphp側でエラーが発生した際のフロント側の対応（エラー通知
- [ ] 実際にjp_send_mail() 使ったメールフォームも用意しておきたい
- [ ] ドキュメントの作成
- [ ] Vueにて個数が可変する要素に、ルールPHPにて値の変更ができるか（文字変換等）
- [ ] Validy側のデフォルトCSS用意しておく？
  - [ ] バルーン型エラースタイル用意しててもいいかも

- [ ] VALIDY_WAIT_INTERVAL 使わなくても良い構成にしたいな。（時間的にwaitじゃなくて、複数Promiseを待つみたいにすれば効率的
- [ ] 古いPHPでのテスト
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
