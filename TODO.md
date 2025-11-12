# TODO

- ヘルパー関数用意する？
  - __EMPTY() // 標準は「<span class="empty">－</span>」
  - __EMPTY('comapny_name', '<span class="empty">（未選択）</span>')
  - __LINK('Yahoo!', 'http://www.yahoo.co.jp/', 'アイコン') // blank標準

- [ ] カスタムコンポーネントで `<aaa-bbb name="xxx">` みたいなのがあったときに、本来なら VALIDY_INPUT_QUERY のルールがあるので無視するはずが、ひっかかってエラーになってる。
  - [ ] 逆に <input type="submit" name="draft" value="下書き"> は入ってくるデータの対象としてほしいのに入ってこない？
- [ ] 共通の処理 $rule['__before'], $rule['__after'] とかあってもいいかも
- [X] submit時にエラーが返ってきてるがフォーム画面上にエラーが無い場合、画面遷移しないだけなんだけど、これだとわかりにくいのでこのケースが検出される場合は console.warn() を出すようにする。
- [X] $entry->xxx のようなデータを扱う場合、__VALUED() そのまま使えないので$_POSTにセットしないといけないけどそれもナンセンスなので、\VD::set_values($entry->to_array()) すると __VALUES()で使えるみたいなことしたいな。
  - もしくは `__VALUED('キー名')` ではなく `__valued($entry->xxx)` のように小文字の関数名にするか・・。
  - ➡ validy.php-1.0.11 にて、`__VALUED([$_POST['dataname'])` ができるようになった。
- [ ] reCAPTCHA v3 もサンプル実装しておきたい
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

- [ ] @$formdata['media'] のように `@`をつけないとエラーになる場合があるのをなんとかしたい。せめて全てのルールキーは null で初期セットしておけないか（いや、正しい反応だから、いいのかな・・）
- [ ] `data-vd-xxx` -> `vd-xxx` と省略して書けるようにもする？
- [ ] 対応するバリデーションルールが無いと vd-ok になるのはまずいのでは。エラー処理か、なにもしないか。
- [ ] バルーン型エラースタイル用意しててもいいかも
- [ ] VALIDY_WAIT_INTERVAL 使わなくても良い構成にしたいな。（時間的にwaitじゃなくて、複数Promiseを待つみたいにすれば効率的
- [ ] すべての要素標準で想定以上の長さのデータを受け付けないようにしたい。

- [ ] data-vd-groupで括ったグループ要素内で、入力要素同士でのフォーカス移動は発火しないけど、別のDIVとかの要素にフォーカス映ると発火しちゃう。特殊なCSSとかだとDIV要素使ってボタン表現したりがあるので、なんとかしたい。（水産のoptions選択）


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



<div data-vd-error="category_ids1[0]"></div>

のように、

<div data-vd-error="category_ids1"></div>

よりも詳細なのがあればそっちをエラー出力のメインとしたい。
ブランケットを無視するようなやり方だと、以下の２つのケースの区別がつかなくなる
----------------
<select name="items[]" multiple>
----------------
<select name="items[]">
<select name="items[]">
<select name="items[]">
----------------

非常に厄介なので無視でもいいかもしれない。もっといい方法や考え方を見つけたらそれ対応するほうがいいかも
