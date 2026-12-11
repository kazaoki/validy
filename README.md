# Validy

Validy は、PHP で書いたバリデーションルールをブラウザ上のチェックと送信時の最終チェックで共用するための、フォーム用バリデーションライブラリです。

利用者が入力要素からフォーカスを外すかフォームを送信すると、Validy の JavaScript が入力値を PHP 側へ送ります。PHP 側ではルール定義に沿って判定が行われ、エラーメッセージと、ルール側で変換された入力値（全角・半角変換など）がフォームへ反映されます。同じ判定を JavaScript と PHP の両方に書く必要はありません。

## 目次

- 特徴
- 動作環境
- インストール
- 使い方
- バリデーションフロー
- ルール定義
- 要素別サンプル
- 配列、グルーピング、カスタムルール
- エラー表示と状態表示
- 属性リファレンス
- ヘルパーと判定メソッド
- 応用
- サンプルとテスト
- 注意点
- ライセンス

## 特徴

- ルールは項目ごとに PHP のクロージャで定義します。エラーメッセージを `return` するとエラーが表示され、値を書き換えると変換後の値が入力欄へ反映されます
- 全角／半角、ひらがな／カタカナ、半角数字への変換と、電話番号、郵便番号、メールアドレス、日付、時刻、URL、ひらがな／カタカナの判定メソッドを用意しています
- 郵便番号（`zip1` + `zip2`）のように複数要素をひとまとめにして判定できます。グループ内でのフォーカス移動ではバリデーションが発火しません
- `name="onamae[1]"` のような配列項目にも同じルールが適用されます
- `__VALUED()`、`__CHECKED()`、`__SELECTED()`、`__HIDDENS()` で確認画面の値表示と hidden 展開を書けます。CSRF トークンの生成・検証・クリアも用意しています
- エラーテンプレート、エラー表示位置、状態クラス、フックを `data-vd-*` 属性で設定できます
- Composer や npm パッケージは不要です。WordPress テンプレート内で使う場合は、POST データのスラッシュが `wp_unslash()` で除去されます

## 動作環境

- PHP が動作する Web サーバー
  <!-- 要確認: 対応 PHP バージョン（旧仕様.md では「PHP 5.4 ～ 8.3、要確認」） -->
- `fetch` と `MutationObserver` に対応したブラウザ

## インストール

利用者は `html/validy/` 配下のファイルを、Web サーバーからアクセスできる場所へ配置します。

```text
validy/
├── validy.php      … PHP 本体
├── validy.js       … JavaScript 本体
└── rules/
    └── contact.php … ルール定義（フォームごとに作成）
```

## 使い方

### 1. 入力画面

利用者は PHP と JS を読み込み、フォームの `data-vd` 属性に「Validy PHP へのパス」と「ルール名（`rules/` 配下のファイル名、拡張子なし）」を指定します。

```php
<?php require_once './validy/validy.php' ?>
<script src="./validy/validy.js"></script>

<form action="./confirm.php" method="post" data-vd="./validy/validy.php?rules=contact">
  <!-- CSRF トークン（任意） -->
  <input type="hidden" name="_csrf" value="<?= __CSRF_GEN('contact') ?>">

  <div>
    お名前
    <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
  </div>

  <div>
    メールアドレス
    <input type="text" name="email" value="<?= __VALUED('email') ?>">
  </div>

  <button type="submit">確認画面へ</button>
</form>
```

エラーは各入力要素の近くに自動で表示されます。表示位置を指定したい場合は、任意の場所に `<div data-vd-error="onamae"></div>` のように書きます。

### 2. ルール定義（`validy/rules/contact.php`）

利用者は項目名をキーに、判定用のクロージャを定義します。エラーの場合はメッセージ文字列を `return` し、問題なければ何も返しません。`$value` は参照渡しのため、書き換えると変換後の値がフォームへ反映されます。

```php
<?php

global $VD_RULES;

// お名前
$VD_RULES['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 全角に変換
	$value = \VD::to_zen($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// メールアドレス
$VD_RULES['email'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角に変換
	$value = \VD::to_han($value);
	// 入力必須
	if(\VD::is_empty($value)) return 'メールアドレスを入力してください。';
	if(!\VD::is_email($value, 1)) return '正しいメールアドレスを入力してください。';
};
```

### 3. 確認画面

利用者は `__HIDDENS()` で入力値を hidden 要素として展開し、`__VALUED()` で表示します。CSRF トークンも hidden 要素として次の画面へ渡ります。

```php
<?php require_once './validy/validy.php' ?>
<script src="./validy/validy.js"></script>

<form action="./send.php" method="post" data-vd="./validy/validy.php?rules=contact">
  <?= __HIDDENS() ?>

  <div>お名前：<?= __VALUED('onamae') ?></div>
  <div>メールアドレス：<?= __VALUED('email') ?></div>

  <button type="submit" formaction="./">修正する</button>
  <button type="submit">送信する</button>
</form>
```

### 4. 送信処理（最終チェック）

ブラウザ側のチェックだけでは、JavaScript を無効にした送信や改変したリクエストを止められません。そのため送信処理の冒頭で、同じルールによる最終バリデーションと CSRF チェックを行います。

```php
<?php
require __DIR__ . '/validy/validy.php';
require __DIR__ . '/validy/rules/contact.php';

// CSRF チェック
if(!isset($_POST['_csrf']) || !__CSRF_AUTH($_POST['_csrf'], 'contact')) {
	http_response_code(400);
	exit('CSRF token is invalid.');
}

// 最終バリデーション
$errors = \VD::validation();
if(!\VD::is_empty($errors)) {
	http_response_code(400);
	exit('Validation error: ' . implode(', ', array_keys($errors)));
}

// ここでメール送信などの処理を行う

__CSRF_CLEAR('contact');
header('Location: ./finish.php');
```

## バリデーションフロー

```mermaid
sequenceDiagram
  participant 入力フォーム
  participant Validy-JS
  participant Validy-PHP
  participant ルールPHP

  note left of 入力フォーム: 要素の blur や<br>フォーム送信で発火
  入力フォーム->>Validy-JS: 入力データまとめ
  Validy-JS->>Validy-PHP: データ送信
  Validy-PHP->>ルールPHP: 全ルールチェック
  ルールPHP->>Validy-PHP: 入力値の更新とエラー
  Validy-PHP->>Validy-JS: 結果をまとめて返却
  Validy-JS->>入力フォーム: 入力値とエラー表示を反映
  note right of 入力フォーム: 要素ごとの発火では<br>対象要素だけに反映
```

要素ごとのチェックでも、PHP 側ではすべてのルールが実行されます。画面へ反映されるのは、発火した要素と、その要素に連動するエラー表示だけです。フォーム送信時は、すべての要素へ結果が反映され、エラーがなければフォームが送信されます。エラーがある場合は、最初のエラー表示位置まで画面がスクロールします。

入力値は、ルールの実行前に空白の除去と改行コードの統一が行われます。

## ルール定義

### クロージャの引数

```php
$VD_RULES['項目名'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 判定を行い、エラーならメッセージを return する
};
```

| 引数        | 内容                                                                 |
| ----------- | -------------------------------------------------------------------- |
| `$value`    | 対象項目の入力値。参照渡しのため、書き換えるとフォームへ反映される   |
| `$keys`     | 項目名を分解した配列。`name="family[1][age]"` なら `['family', '1', 'age']` |
| `$formdata` | フォーム全体の入力データ。他項目との比較に使う                       |
| `$errors`   | エラー配列。他の項目へエラーを付ける場合に直接書き込む               |
| `$adds`     | グループ情報とファイル情報を含む追加データ                           |

ルール名は、要素の `name` から添字を取り除いた文字列です。`name="colors[]"` には `$VD_RULES['colors']` が、`name="user[50]"` には `$VD_RULES['user']` が対応します。

### エラーの付け方

通常はエラーメッセージを `return` します。別の項目へエラーを付けたい場合は、`$errors` へ直接書き込みます。

```php
// メールアドレス（確認用）
$VD_RULES['email2'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$value = \VD::to_han($value);
	if(\VD::is_empty($value)) return '確認用メールアドレスを入力してください。';
	if($value !== $formdata['email']) return '同じメールアドレスを入力してください。';
};
```

### 値の変換

`$value` を書き換えると、変換後の値が入力欄と送信データへ反映されます。全角・半角変換や、空白の除去をルールの冒頭で行う使い方が基本です。

```php
// 電話番号
$VD_RULES['tel'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// 半角数字に変換
	$value = \VD::to_num($value);
	if(\VD::is_empty($value)) return '電話番号を入力してください。';
	if(!\VD::is_tel($value)) return '正しい電話番号を入力してください。';
};
```

## 要素別サンプル

要素ごとに、HTML、ルール定義、ルールへ渡る `$value` と `$keys` の例を並べます。

| 要素                   | `name` の書き方   | `$value` に入る値       |
| ---------------------- | ----------------- | ----------------------- |
| テキスト入力           | `onamae`          | 文字列                  |
| ラジオボタン           | `gender`          | 選択された値            |
| チェックボックス       | `colors[]`        | 選択された値の配列      |
| セレクト（単数選択）   | `pref`            | 選択された値            |
| セレクト（複数選択）   | `prefs[]`         | 選択された値の配列      |
| テキストエリア         | `message`         | 文字列                  |
| ファイル要素           | `file1`           | ファイル情報の配列      |

---

### 📝 テキスト入力

**HTML**

```php
<div>
  お名前
  <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
</div>
```

**ルール定義**

```php
$VD_RULES['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$value = \VD::to_zen($value);
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};
```

> [!TIP]
> 「山田 一郎」と入力した場合、ルールへは次の値が渡ります。
>
> ```php
> $value => '山田 一郎'
> $keys  => ['onamae']
> ```

---

### 🔘 ラジオボタン

**HTML**

```php
<div>
  性別
  <input name="gender" type="radio" value="男性"<?= __CHECKED('gender', '男性') ?>>男性
  <input name="gender" type="radio" value="女性"<?= __CHECKED('gender', '女性') ?>>女性
  <input name="gender" type="radio" value="その他"<?= __CHECKED('gender', 'その他') ?>>その他
</div>
```

**ルール定義**

```php
$VD_RULES['gender'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return '性別を選択してください。';
};
```

> [!TIP]
> 「男性」を選択した場合、ルールへは次の値が渡ります。未選択の場合は空の値が渡ります。
>
> ```php
> $value => '男性'
> $keys  => ['gender']
> ```

---

### ☑️ チェックボックス

複数選択のチェックボックスでは、`name` の末尾に `[]` を付けます。選択された値が配列でルールへ渡ります。

**HTML**

```php
<div>
  好きな色（複数選択可）
  <input name="colors[]" type="checkbox" value="赤"<?= __CHECKED('colors', '赤') ?>>赤
  <input name="colors[]" type="checkbox" value="青"<?= __CHECKED('colors', '青') ?>>青
  <input name="colors[]" type="checkbox" value="黄"<?= __CHECKED('colors', '黄') ?>>黄
</div>
```

**ルール定義**

```php
$VD_RULES['colors'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return '好きな色を1つ以上選択してください。';
};
```

> [!TIP]
> 「赤」と「黄」を選択した場合、ルールへは次の値が渡ります。
>
> ```php
> $value => ['赤', '黄']
> $keys  => ['colors']
> ```

---

### 🔽 セレクト（単数選択）

**HTML**

```php
<div>
  都道府県
  <select name="pref">
    <option value="">－</option>
    <option value="宮城県"<?= __SELECTED('pref', '宮城県') ?>>宮城県</option>
    <option value="福島県"<?= __SELECTED('pref', '福島県') ?>>福島県</option>
    <option value="秋田県"<?= __SELECTED('pref', '秋田県') ?>>秋田県</option>
  </select>
</div>
```

**ルール定義**

```php
$VD_RULES['pref'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return '都道府県を選択してください。';
};
```

> [!TIP]
> 「宮城県」を選択した場合、ルールへは次の値が渡ります。
>
> ```php
> $value => '宮城県'
> $keys  => ['pref']
> ```

---

### 📋 セレクト（複数選択）

複数選択のセレクトでは、`name` の末尾に `[]` を付けて `multiple` 属性を指定します。

**HTML**

```php
<div>
  都道府県（複数選択可）
  <select name="prefs[]" multiple>
    <option value="宮城県"<?= __SELECTED('prefs', '宮城県') ?>>宮城県</option>
    <option value="福島県"<?= __SELECTED('prefs', '福島県') ?>>福島県</option>
    <option value="秋田県"<?= __SELECTED('prefs', '秋田県') ?>>秋田県</option>
  </select>
</div>
```

**ルール定義**

```php
$VD_RULES['prefs'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return '都道府県を1つ以上選択してください。';
};
```

> [!TIP]
> 「宮城県」と「秋田県」を選択した場合、ルールへは次の値が渡ります。
>
> ```php
> $value => ['宮城県', '秋田県']
> $keys  => ['prefs']
> ```

---

### 🗒️ テキストエリア

**HTML**

```php
<div>
  お問い合わせ内容
  <textarea name="message"><?= __VALUED('message') ?></textarea>
</div>
```

**ルール定義**

```php
$VD_RULES['message'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return 'お問い合わせ内容を入力してください。';
};
```

> [!TIP]
> 入力された文字列がそのまま `$value` へ渡り、`$keys` は `['message']` になります。

---

### 📎 ファイル要素

ファイル要素では、選択されたファイルの名前、サイズ、MIMEタイプがルールへ渡ります。ファイル本体は通常のフォーム送信で送られます。

**HTML**

```php
<form action="./confirm.php" method="post" enctype="multipart/form-data"
  data-vd="./validy/validy.php?rules=file">
  <div>
    添付ファイル
    <input type="file" name="file1">
  </div>
  <button type="submit">確認画面へ</button>
</form>
```

**ルール定義**

```php
$VD_RULES['file1'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(\VD::is_empty($value)) return 'ファイルを選択してください。';
	// $value => ['name' => ファイル名, 'size' => サイズ（バイト）, 'type' => MIMEタイプ]
};
```

複数ファイルの場合は `name="files[]"` と `multiple` 属性を使い、ルール名の末尾に `[]` を付けます。`$value` にはファイル情報の配列が渡ります。

```php
$VD_RULES['files[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(count((array)$value) < 2) return 'ファイルを2つ以上選択してください。';
};
```

> [!NOTE]
> フォームへ `data-vd-with-image-size` 属性を付けると、画像ファイルの幅と高さもファイル情報へ含まれます。確認画面を経由する構成では、アップロード済みファイルの情報を hidden 要素で引き継ぐ処理が別に必要です。実装例は `html/forms/file/` を参照してください。

## 配列、グルーピング、カスタムルール

### 添字付きの項目

繰り返しの項目では、`name` に添字を付けます。同じルールが要素ごとに実行され、`$keys` に添字が入ります。

```php
<div>
  ユーザー1
  名前：<input name="onamae[1]" type="text" value="<?= __VALUED('onamae[1]') ?>">
  年齢：<input name="age[1]" type="text" value="<?= __VALUED('age[1]') ?>">
</div>
<div>
  ユーザー2
  名前：<input name="onamae[2]" type="text" value="<?= __VALUED('onamae[2]') ?>">
  年齢：<input name="age[2]" type="text" value="<?= __VALUED('age[2]') ?>">
</div>
```

```php
$VD_RULES['onamae'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	// $keys は ['onamae', '1']、次に ['onamae', '2'] となる
	if(\VD::is_empty($value)) return 'お名前を入力してください。';
};
```

多次元の添字も使えます。`name="family[1][age]"` の場合、`$keys` は `['family', '1', 'age']` になります。

### 空ブラケット `[]` の使い分け

空ブラケット `[]` を付けてよいのは、チェックボックスと複数選択セレクトだけです。テキスト入力などに付けると、PHP 側で `[0]`、`[1]` のような添字へ変換され、エラー表示の対応が分かりにくくなります。繰り返しのテキスト入力では、添字を明示してください。

### 配列を1回で受け取る

ルール名の末尾に `[]` を付けると、同じ項目名のデータをまとめて1回で受け取れます。項目ごとにエラーを付けたい場合は、`$errors` へ直接書き込みます。

```php
// 追加メール先（mail[0]、mail[1]、mail[2]）
$VD_RULES['mail[]'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	foreach($value as $index => $input) {
		$value[$index] = \VD::to_zen($input);
		if(\VD::is_empty($value[$index])) {
			$errors['mail['.$index.']'] = '追加メール先'.($index + 1).'を入力してください。';
		}
	}
};
```

### グルーピング

まとめたい要素の親タグへ `data-vd-group="グループ名"` を付けると、子要素の値が配列でグループ名のルールへ渡ります。グループ内の要素間でフォーカスが移動しても、バリデーションは発火しません。グループの外へフォーカスが移ったときに実行されます。

```php
<div data-vd-group="zip">
  郵便番号
  <input name="zip1" type="text" value="<?= __VALUED('zip1') ?>"> -
  <input name="zip2" type="text" value="<?= __VALUED('zip2') ?>">
</div>
```

```php
// 郵便番号（zip1、zip2 の個別ルールは作らない）
$VD_RULES['zip'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	$value['zip1'] = \VD::to_num(@$value['zip1']);
	$value['zip2'] = \VD::to_num(@$value['zip2']);
	if(\VD::is_empty($value['zip1']) || \VD::is_empty($value['zip2'])) {
		return '郵便番号を入力してください。';
	}
};
```

```php
// 「980」と「0001」を入力した場合
$value => ['zip1' => '980', 'zip2' => '0001']
$keys  => ['zip']
```

エラーはグループ名をキーに表示されます。表示位置を指定する場合は `<div data-vd-error="zip"></div>` と書きます。

### グルーピングと配列の組み合わせ

グループ名へ添字を付けると、繰り返しのグループを扱えます。

```php
<div>
  ユーザー1
  <div data-vd-group="zip[1]">
    郵便番号：
    <input name="zip1[1]" type="text" value="<?= __VALUED('zip1[1]') ?>"> -
    <input name="zip2[1]" type="text" value="<?= __VALUED('zip2[1]') ?>">
  </div>
</div>
<div>
  ユーザー2
  <div data-vd-group="zip[2]">
    郵便番号：
    <input name="zip1[2]" type="text" value="<?= __VALUED('zip1[2]') ?>"> -
    <input name="zip2[2]" type="text" value="<?= __VALUED('zip2[2]') ?>">
  </div>
</div>
```

ルール名を `$VD_RULES['zip']` とすると、グループごとにルールが実行され、`$keys` は `['zip', '1']`、次に `['zip', '2']` となります。`$value` のキーは子要素の `name` そのもの（`zip1[1]` など）になるため、参照するときは注意してください。

### カスタムルール

入力要素が存在しないルールも定義できます。エラー表示位置へ `data-vd-error="ルール名"` を書き、同じ名前のルールを定義します。判定には `$formdata` を使います。`$value` には `null` が渡ります。

```php
<div data-vd-error="date_range"></div>
```

```php
$VD_RULES['date_range'] = function(&$value, $keys, &$formdata, &$errors, $adds)
{
	if(@$formdata['date_from'] > @$formdata['date_to']) {
		return '終了日は開始日以降の日付を入力してください。';
	}
};
```

カスタムルールのエラーは、フォーム送信時に表示されます。特定の要素のチェックに合わせて表示したい場合は、`data-vd-relay` 属性を使います。使い方は「エラー表示と状態表示」を参照してください。

## エラー表示と状態表示

### エラー表示位置

エラー表示用の要素を手で書かない場合、Validy が要素の近くへ `<div data-vd-error="項目名"></div>` を自動で追加します。追加先は、要素に最も近い親タグ（既定では `DIV`、`TD`、`DD`、`LI`）の中です。

表示位置を指定したい場合は、任意の場所へ次のように書きます。

```php
<div data-vd-error="onamae"></div>
```

### エラーテンプレート

エラー表示のHTMLは、フォームの `data-vd-error-template` 属性で変更できます。`{ERROR}` がエラーメッセージへ置き換わります。既定値は次のとおりです。

```html
<form data-vd="./validy/validy.php?rules=contact"
  data-vd-error-template='<div class="error" aria-live="{ERROR}">{ERROR}</div>'>
```

親タグの候補は `data-vd-error-parent-tag` 属性で変更できます。タグ名を優先順位の順に、カンマ区切りで指定します。

```html
<form data-vd="./validy/validy.php?rules=contact"
  data-vd-error-parent-tag="P,DIV,TD,DD">
```

### 状態クラス

バリデーションの状態に応じて、要素やグループの親タグへクラスが付きます。CSSで入力欄の枠色などを変える場合に使います。

| 状態               | 既定のクラス | 変更する属性              |
| ------------------ | ------------ | ------------------------- |
| 初期化中           | `vd-init`    | `data-vd-state-init`      |
| バリデーション実行中 | `vd-valid`   | `data-vd-state-valid`     |
| エラーなし         | `vd-ok`      | `data-vd-state-ok`        |
| エラーあり         | `vd-ng`      | `data-vd-state-ng`        |

入力要素とは別の要素へ状態クラスを付けたい場合は、その要素へ `data-vd-state="項目名"` を付けます。

```php
<div data-vd-state="onamae">
  お名前
  <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
</div>
```

### エラー表示の連動

要素へ `data-vd-relay` 属性を付けると、その要素のチェック時に、指定した項目のエラー表示も更新されます。カスタムルールのエラーを、関係する要素のチェックに合わせて表示する場合に使います。項目名はカンマ区切りで複数指定できます。

```php
<input type="text" name="date_from" data-vd-relay="date_range">
<input type="text" name="date_to" data-vd-relay="date_range">
<div data-vd-error="date_range"></div>
```

### 準備が終わるまで隠す

Validy の初期化が終わるまで要素を隠したい場合は、`data-vd-cloak` 属性とCSSを使います。初期化が終わると、Validy が表示を戻します。

```html
<style>
  [data-vd-cloak] { display: none; }
</style>

<div data-vd-cloak>
  <button type="submit">確認画面へ</button>
</div>
```

## 属性リファレンス

### フォームへ付ける属性

| 属性                             | 例                                                     | 説明                                                                 |
| -------------------------------- | ------------------------------------------------------ | -------------------------------------------------------------------- |
| `data-vd`                        | `./validy/validy.php?rules=contact`                    | Validy PHP へのパスとルール名（拡張子なし）の指定                    |
| `data-vd-partial`                | `no`                                                   | `no` の場合は要素ごとのチェックを行わず、送信時のみ実行する          |
| `data-vd-error-template`         | `<div class="error">{ERROR}</div>`                     | エラー表示用テンプレート。`{ERROR}` がメッセージへ置き換わる         |
| `data-vd-error-parent-tag`       | `P,DIV,TD,DD`                                          | エラー表示を自動追加する親タグの候補を優先順位順に指定               |
| `data-vd-state-init`             | `vd-init`                                              | 初期化中に付くクラス名                                               |
| `data-vd-state-valid`            | `vd-valid`                                             | バリデーション実行中に付くクラス名                                   |
| `data-vd-state-ok`               | `vd-ok`                                                | エラーがない場合に付くクラス名                                       |
| `data-vd-state-ng`               | `vd-ng`                                                | エラーがある場合に付くクラス名                                       |
| `data-vd-with-image-size`        | （値なし）                                             | 画像ファイルの幅と高さをファイル情報へ含める                         |
| `data-vd-ignore`                 | （値なし）                                             | このフォームのバリデーションを行わない                               |

### フック

フォームへフック属性を付けると、処理の各段階でJavaScriptの関数を実行できます。値には、引数を受け取る関数式を書きます。

```html
<form data-vd="./validy/validy.php?rules=contact"
  data-vd-hook-ready="data => console.log('ready')"
  data-vd-hook-error="data => console.log(data)">
```

| 属性                               | 実行される時点                                   |
| ---------------------------------- | ------------------------------------------------ |
| `data-vd-hook-ready`               | Validy の準備が終わったとき                      |
| `data-vd-hook-form-submit`         | フォーム送信のチェックを始める前                 |
| `data-vd-hook-form-submit-success` | 送信時チェックでエラーがなかったとき             |
| `data-vd-hook-form-submit-error`   | 送信時チェックでエラーがあったとき               |
| `data-vd-hook-prepare-data`        | フォームデータをまとめる前                       |
| `data-vd-hook-adjust-data`         | フォームデータをまとめたあと                     |
| `data-vd-hook-before-fetch`        | PHP へデータを送る前                             |
| `data-vd-hook-fetched`             | PHP から結果を受け取ったあと                     |
| `data-vd-hook-before-update`       | 結果をフォームへ反映する前                       |
| `data-vd-hook-updated`             | 結果をフォームへ反映したあと                     |
| `data-vd-hook-error`               | バリデーションの通信でエラーが起きたとき         |

### 要素へ付ける属性

| 属性                  | 例                          | 説明                                                                 |
| --------------------- | --------------------------- | -------------------------------------------------------------------- |
| `data-vd-group`       | `zip`、`zip[1]`             | 子要素をまとめてグループ名のルールへ渡す                             |
| `data-vd-error`       | `onamae`                    | エラーメッセージの表示位置                                           |
| `data-vd-state`       | `onamae`                    | 指定した項目の状態クラスをこの要素へ付ける                           |
| `data-vd-relay`       | `date_range`                | この要素のチェック時に、指定した項目のエラー表示も更新する           |
| `data-vd-on`          | `input,change`              | チェックを実行するイベントを指定する。既定は `change` と `blur`（ファイル要素は `change` のみ） |
| `data-vd-submit-only` | （値なし）                  | 要素ごとのチェックを行わず、送信時のみ実行する                       |
| `data-vd-ignore`      | （値なし）                  | この要素をバリデーションの対象から外す                               |
| `data-vd-cloak`       | （値なし）                  | 初期化が終わるまで隠す要素に付ける（CSSの指定も必要）                |

### 送信ボタンなどへ付ける属性

次の属性は、`data-vd` 属性のないフォームでも使えます。

| 属性                    | 例              | 説明                                                                 |
| ----------------------- | --------------- | -------------------------------------------------------------------- |
| `data-vd-submit`        | `./`            | クリック時に、指定したURLへフォームを送信する（戻るボタンなど）      |
| `data-vd-submit-force`  | `./`            | バリデーションを行わずに、指定したURLへフォームを送信する            |
| `data-vd-href`          | `./list.php`    | クリック時に、指定したURLへ移動する                                  |

## ヘルパーと判定メソッド

### HTML側で使えるエイリアス関数

| 関数                            | クラスメソッド           | 説明                                                   |
| ------------------------------- | ------------------------ | ------------------------------------------------------ |
| `__H($value)`                   | `\VD::h()`               | HTML エスケープ                                        |
| `__VALUED('name')`              | `\VD::valued()`          | 項目の値をエスケープして返す                           |
| `__VALUED_RAW('name')`          | `\VD::valued_raw()`      | 項目の値をエスケープせずに返す                         |
| `__CHECKED('name', '対象値')`   | `\VD::checked()`         | 一致すれば ` checked` を返す                           |
| `__SELECTED('name', '対象値')`  | `\VD::selected()`        | 一致すれば ` selected` を返す                          |
| `__HIDDENS()`                   | `\VD::hiddens()`         | フォームデータを hidden タグとして展開                 |
| `__LENGTH('name')`              | `\VD::length()`          | 項目の値の文字数を返す                                 |
| `__CSRF_GEN('識別名')`          | `\VD::csrf_generate()`   | CSRF トークンを生成                                    |
| `__CSRF_AUTH($token, '識別名')` | `\VD::csrf_auth()`       | CSRF トークンを検証                                    |
| `__CSRF_CLEAR('識別名')`        | `\VD::csrf_clear()`      | CSRF トークンをクリア                                  |

`__VALUED()` の第2引数には配列値の連結子、第3引数には各値の接頭辞を指定できます。

```php
<?= __VALUED('colors', '<br>', '・') ?>
```

`__` から始まる関数が他のシステムで定義済みの場合は、クラスメソッドを直接使ってください。

### CSRFトークン

入力画面でトークンを hidden 要素へ入れ、送信処理で検証し、処理が終わったらクリアします。クリアすると、同じトークンでの再送信を防げます。識別名を付けると、フォームごとにトークンを使い分けられます。識別名を省略した場合は `vd-form` が使われます。

```php
// 入力画面
<input type="hidden" name="_csrf" value="<?= __CSRF_GEN('contact') ?>">

// 送信処理
if(!isset($_POST['_csrf']) || !__CSRF_AUTH($_POST['_csrf'], 'contact')) {
	http_response_code(400);
	exit('CSRF token is invalid.');
}

// 処理が終わったあと
__CSRF_CLEAR('contact');
```

### 変換・判定メソッド

| メソッド                  | 説明                                       |
| ------------------------- | ------------------------------------------ |
| `\VD::to_zen($value)`     | 全角に変換                                 |
| `\VD::to_han($value)`     | 半角に変換                                 |
| `\VD::to_hira($value)`    | ひらがなに変換                             |
| `\VD::to_kata($value)`    | カタカナに変換                             |
| `\VD::to_num($value)`     | 半角数字に変換                             |
| `\VD::is_empty($value)`   | 空かどうか。配列は全て空の場合に `true`    |
| `\VD::has_empty($value)`  | 配列の中に空が含まれているか               |
| `\VD::is_num($value)`     | 数値かどうか                               |
| `\VD::is_tel($value)`     | 電話番号として妥当か                       |
| `\VD::is_zip($value)`     | 郵便番号として妥当か                       |
| `\VD::is_email($value)`   | メールアドレスとして妥当か                 |
| `\VD::is_date($value)`    | 日付として妥当か                           |
| `\VD::is_time($value)`    | 時刻として妥当か                           |
| `\VD::is_url($value)`     | URL として妥当か                           |
| `\VD::is_hira($value)`    | ひらがなのみか                             |
| `\VD::is_kata($value)`    | カタカナのみか                             |

`is_email()` と `is_url()` の第2引数へ `1` を渡すと、ドメイン部分の形式も確認します。`is_date()` と `is_time()` は、文字列のほかに年・月・日や時・分・秒を分けて渡す書き方も使えます。

### 空チェックの違い

配列の空チェックでは、`is_empty()` と `has_empty()` を組み合わせて未入力のパターンを判定します。

| 入力の状態 | `is_empty()` | `!is_empty()` | `has_empty()` | `!has_empty()` |
| ---------- | ------------ | ------------- | ------------- | -------------- |
| 全て空     | true         | false         | true          | false          |
| 一部だけ入力 | false        | true          | true          | false          |
| 全て入力   | false        | true          | false         | true           |

## 応用

### バリデーションを手動で実行する

Validy のインスタンスは、セットアップされたフォーム要素の `validy` プロパティへ入ります。`valid()` メソッドで、項目を指定したチェックや全体のチェックを実行できます。

```js
const form = document.getElementById('contact-form');
form.validy.valid('photo');            // 項目を指定して実行
form.validy.valid(['photo', 'colors']); // 複数項目を指定して実行
form.validy.valid();                    // 全体を実行（送信はしない）
```

要素自体にも `valid()` メソッドが付くため、`element.valid()` でもその要素のチェックを実行できます。

### フォームを複数ページに分ける

ページごとにルールファイルを分け、各ページの `data-vd` 属性で対応するルール名を指定します。最終チェックでは、すべてのルールファイルを読み込んでから `\VD::validation()` を実行します。

```php
require __DIR__ . '/validy/validy.php';
require __DIR__ . '/validy/rules/step1.php';
require __DIR__ . '/validy/rules/step2.php';
$errors = \VD::validation();
```

### reCAPTCHAと組み合わせる

reCAPTCHA の応答トークンを項目として扱い、ルールの中でGoogleの検証APIへ問い合わせます。実装例は `html/forms/recaptcha/` と `html/validy/rules/recaptcha.php` を参照してください。秘密鍵は、利用者自身の鍵へ置き換えてください。

### 他のライブラリと組み合わせる

Vue.js で要素が再生成される場合でも、Validy はDOMの変化を検知して再セットアップを行います。CKEditor、AjaxZip（郵便番号から住所を補完）、jQueryカレンダーとの組み合わせ例は `html/forms/` 配下にあります。連携先のライブラリが値を書き換える場合は、`data-vd-submit-only` 属性で要素ごとのチェックを止め、連携先のイベントから `valid()` を呼ぶ方法も使えます。

## サンプルとテスト

- `html/` — テキスト、ラジオ、チェックボックス、セレクト、テキストエリア、ファイル添付、reCAPTCHA、Vue.js、CKEditor、AjaxZip、カレンダー連携の動作サンプルと、汎用お問い合わせフォームの例
- `html/validy/rules/` — サンプル用のルール定義
- `tests/` — Playwright による E2E テスト

E2E テストは、Lampy でサイトを起動した状態で実行します。初回だけ `npm install` を実行し、そのあとは `lp test`（または `npx playwright test`）で実行できます。対象URLは環境変数 `VALIDY_BASE_URL` で変更でき、既定値は `https://localhost` です。

## 注意点

- ブラウザ側のバリデーションは入力補助です。送信処理では必ずサーバー側の最終チェック（`\VD::validation()`）を行ってください
- CSRF トークンは PHP セッションに保存されます
- ルール名（`?rules=...`）に使える文字は英数字、`_`、`-`、`/` のみです。サブフォルダのルールは `?rules=under/text2` のように指定します
- ルールファイルは `validy/rules/` 配下へ置きます。ルール名に拡張子は付けません

## ライセンス

<!-- 要確認: ライセンス未定。MIT 等を決めたら LICENSE ファイルとあわせて記載 -->
