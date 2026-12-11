# Validy

Validy は、PHP で書いたバリデーションルールをブラウザ上のチェックと送信時の最終チェックで共用するための、フォーム用バリデーションライブラリです。

利用者が入力要素からフォーカスを外すかフォームを送信すると、Validy の JavaScript が入力値を PHP 側へ送ります。PHP 側ではルール定義に沿って判定が行われ、エラーメッセージと、ルール側で変換された入力値（全角・半角変換など）がフォームへ反映されます。同じ判定を JavaScript と PHP の両方に書く必要はありません。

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
  <!-- 要確認: 対応 PHP バージョン（仕様.md では「PHP 5.4 ～ 8.3、要確認」） -->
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

クロージャの引数は次のとおりです。

| 引数        | 内容                                                                 |
| ----------- | -------------------------------------------------------------------- |
| `$value`    | 対象項目の入力値（参照渡し。書き換えるとフォームへ反映される）       |
| `$keys`     | 項目名のキー配列（配列項目の場合に添字が入る）                       |
| `$formdata` | フォーム全体の入力データ（他項目との比較などに利用）                 |
| `$errors`   | エラー配列（他項目へエラーを付ける場合に利用）                       |
| `$adds`     | 追加情報（`data-vd-options` 属性の値など）                           |

### 3. 確認画面

利用者は `__HIDDENS()` で入力値を hidden 要素として展開し、`__VALUED()` で表示します。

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

## ヘルパー

### HTML 側で使えるエイリアス関数

| 関数                                        | 説明                                                   |
| ------------------------------------------- | ------------------------------------------------------ |
| `__H($value)`                               | HTML エスケープ                                        |
| `__VALUED('name')`                          | 項目の値をエスケープして返す                           |
| `__CHECKED('name', '対象値')`               | 一致すれば ` checked` を返す                           |
| `__SELECTED('name', '対象値')`              | 一致すれば ` selected` を返す                          |
| `__HIDDENS()`                               | フォームデータを hidden タグとして展開                 |
| `__CSRF_GEN('識別名')`                      | CSRF トークンを生成                                    |
| `__CSRF_AUTH($token, '識別名')`             | CSRF トークンを検証                                    |
| `__CSRF_CLEAR('識別名')`                    | CSRF トークンをクリア                                  |

`__` から始まる関数が他のシステムで定義済みの場合は、`\VD::valued()` のようなクラスメソッドを直接使ってください。

### ルール内で使える変換・判定メソッド

| メソッド                  | 説明                                       |
| ------------------------- | ------------------------------------------ |
| `\VD::to_zen($value)`     | 全角に変換                                 |
| `\VD::to_han($value)`     | 半角に変換                                 |
| `\VD::to_hira($value)`    | ひらがなに変換                             |
| `\VD::to_kata($value)`    | カタカナに変換                             |
| `\VD::to_num($value)`     | 半角数字に変換                             |
| `\VD::is_empty($value)`   | 空かどうか（配列は全て空の場合に true）    |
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

## ドキュメント・サンプル

- [仕様.md](仕様.md) — バリデーションフロー、グルーピング、配列項目、フォーム属性の一覧
- [sample.md](sample.md) — 要素ごとのサンプルコード
- `html/` — テキスト、ラジオ、チェックボックス、セレクト、ファイル添付、reCAPTCHA、Vue.js、CKEditor 連携の動作サンプルと、汎用お問い合わせフォームの例
- `cypress/` — Cypress による E2E テスト

## 注意点

- CSRF トークンは PHP セッションに保存されます
- ルール名（`?rules=...`）に使える文字は英数字、`_`、`-`、`/` のみです

## ライセンス

<!-- 要確認: ライセンス未定。MIT 等を決めたら LICENSE ファイルとあわせて記載 -->
