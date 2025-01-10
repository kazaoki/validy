# TODO

- [ ] kz-fileを使わない <input type="file"> の対応
- [ ] CKEditorとの入力欄連動
- [ ] checkboxのテスト
- [ ] Remiderフォームの方、実装
- [ ] kz-fileを使ったフォームサンプル用意
- [ ] validy.phpやルールphp側でエラーが発生した際のフロント側の対応（エラー通知
- [ ] テスト用意した方がいいかも
- [ ] サンプルフォームをタブとかで分ける？
  - dev | 通常 | Vue使用 | kz-file使用 | 標準ファイル | 要素テスト
- [ ] 実際にjp_send_mail() 使ったメールフォームも用意しておきたい
- [ ] ドキュメントの作成
- [ ] Vueにて個数が可変する要素に、ルールPHPにて値の変更ができるか（文字変換等）
- [ ] Validy側のデフォルトCSS用意しておく？
  - [ ] バルーン型エラースタイル用意しててもいいかも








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
