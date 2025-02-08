# Validy サンプルコード

<style style="text/css">
.markdown-preview {
  position: static !important;
  transform: none !important;
  padding: 0 20px !important;
}
.flex { display: flex; gap: 20px; }
.flex > * { margin-top: 5px; }
.flex > *:last-child { flex-grow: 1; }
.admonition.quote { border-left-color: #eee; }
pre[class*=language-] { margin-top: 25px; }
</style>

## 入力画面

```php {.line-numbers}
<!-- Validy PHP ロード -->
<?php require_once './validy/validy.php' ?>

<!-- Validy JS ロード -->
<script src="./validy/validy.js"></script>

<!-- フォームに Validy 適用 -->
<form action="./confirm.php" method="post"
  data-vd="./validy/validy.php?rules=contact"
  data-vd-partial="no"
  data-vd-error-template='<div class="error" aria-live="{ERROR}">{ERROR}</div>'
  data-vd-error-parent-tag="P,DIV,TD,DD"
  data-vd-class-init="vd-init"
  data-vd-class-valid="vd-valid"
  data-vd-class-ng="vd-ng"
  data-vd-class-ok="vd-ok"
  data-vd-hook-ready="data=>console.log()"
  data-vd-hook-before-fetch="data=>console.log({data})"
  data-vd-hook-fetched="data=>console.log({data})"
  data-vd-hook-before-update="data=>console.log({data})"
  data-vd-hook-updated="data=>console.log({data})"
  data-vd-hook-error="data=>console.log({data})"
  data-error-scroll="no"
>
  <table>
    <tr>
      <th>名前</th>
      <td><input type="text" name="onamae" value="<?= __VALUED('onamae') ?>"></td>
    </tr>
  </table>
  <div class="submits" data-vd-cloak>
    <button>確認画面へ</button>
  </div>
</form>
```

## 確認画面

```php {.line-numbers}
<!-- Validy PHP ロード -->
<?php require_once './validy/validy.php' ?>

<!-- Validy JS ロード -->
<script src="./validy/validy.js"></script>

<!-- フォームに Validy 適用 -->
<form action="./send.php" method="post" data-vd="./validy/validy.php?rules=contact">
  <?= __HIDDENS() ?>
  <table>
    <tr>
      <th>名前</th>
      <td><?= __VALUED('onamae') ?></td>
    </tr>
  </table>
  <div class="submits" data-vd-cloak>
    <button formaction="./">戻る</button>
    <button>送信する</button>
  </div>
</form>
```

<!-- prettier-ignore-start -->
!!! note type="text" 要素
    ```php
    <div>
      お名前<br>
      <input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          お名前<br>
          <input name="onamae" type="text" value="山田 一郎">
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['onamae'] = function(&$value, $keys, &$targets, &$formdata, &$errors, $options)
        {
          // 全角に変換
          $value = \VD::to_zen($value);
          // 入力必須
          if(\VD::is_empty($value)) return 'お名前を入力してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => '山田 一郎'
        $keys => ['onamae']
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note type="radio" 要素
    ```php
    <div>
      タイプ<br>
      <input name="type" type="radio" value="申し込み"<?= __CHECKED('type', '申し込み') ?>>申し込み<br>
      <input name="type" type="radio" value="お問い合わせ"<?= __CHECKED('type', 'お問い合わせ') ?>>お問い合わせ<br>
      <input name="type" type="radio" value="その他"<?= __CHECKED('type', 'その他') ?>>その他<br>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          タイプ<br>
          <input name="type" type="radio" value="申し込み" checked>申し込み<br>
          <input name="type" type="radio" value="お問い合わせ">お問い合わせ<br>
          <input name="type" type="radio" value="その他">その他<br>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['type'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 選択必須
          if(!strlen((string)$value)) return 'タイプをいずれか選択してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => '申し込み'
        $name => 'type'
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note type="checkbox" 要素
    通常のPHPの仕様の通り、 `checkbox` が複数選択になる場合は name 値の末尾に `[]` を付けることで `$value` に選択された値の配列が流れてきます。
    ```php
    <div>
      アンケート（複数選択）<br>
      <input name="enquetes[]" type="checkbox" value="回答A"<?= __CHECKED('enquetes', '回答A') ?>>
      <input name="enquetes[]" type="checkbox" value="回答B"<?= __CHECKED('enquetes', '回答B') ?>>
      <input name="enquetes[]" type="checkbox" value="回答C"<?= __CHECKED('enquetes', '回答C') ?>>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          アンケート（複数選択）<br>
          <input name="enquetes[]" type="checkbox" value="回答A" checked>回答A<br>
          <input name="enquetes[]" type="checkbox" value="回答B">回答B<br>
          <input name="enquetes[]" type="checkbox" value="回答C" checked>回答C<br>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['enquetes'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 選択必須
          if(!count((array)$value)) return 'アンケートを１つ以上選択してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => [
          '回答A',
          '回答C',
        ]
        $name => 'enquetes[]' // ※但し __HIDDENS() 展開時にキーが付いてしまうかも
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note select 要素（単数選択プルダウン）
    ```php
    <div>
      都道府県（単数選択）<br>
      <select name="pref">
        <option value="">－</option>
        <option value="青森県"<?= __SELECTED('pref', '青森県') ?>>青森県</option>
        <option value="秋田県"<?= __SELECTED('pref', '秋田県') ?>>秋田県</option>
        <option value="岩手県"<?= __SELECTED('pref', '岩手県') ?>>岩手県</option>
      </select>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          都道府県（ひとつ選択）<br>
          <select name="pref">
            <option value="">－</option>
            <option value="青森県">青森県</option>
            <option value="秋田県" selected>秋田県</option>
            <option value="岩手県">岩手県</option>
          </select>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['pref'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 選択必須
          if(!strlen((string)$value)) return '都道府県をいずれか選択してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => '秋田県'
        $name => 'pref'
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note select-multiple 要素（複数選択リスト）
    ```php
    <div>
      好きな食べ物（複数選択）<br>
      <select name="foods[]" multiple>
        <option value="">－</option>
        <option value="カレーライス"<?= __SELECTED('foods', 'カレーライス') ?>>カレーライス</option>
        <option value="味噌汁"<?= __SELECTED('foods', '味噌汁') ?>>味噌汁</option>
        <option value="焼き肉"<?= __SELECTED('foods', '焼き肉') ?>>焼き肉</option>
      </select>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          好きな食べ物（複数選択）<br>
          <select name="foods[]" multiple>
            <option value="">－</option>
            <option value="カレーライス" selected>カレーライス</option>
            <option value="味噌汁">味噌汁</option>
            <option value="焼き肉" selected>焼き肉</option>
          </select>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['foods'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 選択必須
          if(!count((array)$value)) return '好きな食べ物を１つ以上選択してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => [
          'カレーライス',
          '焼き肉',
        ]
        $name => 'foods[]'
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note textarea 要素
    ```php
    <div>
      お問い合わせ内容<br>
      <textarea name="message"><?= __VALUED('message') ?></textarea>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          お問い合わせ内容<br>
          <textarea name="message" rows="5">test1
        test2
        test3</textarea>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['message'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 選択必須
          if(!strlen((string)$value)) return 'お問い合わせ内容を入力してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => "test1\ntest2\ntest3"
        $name => 'message'
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! note 要素の配列指定について
    以下の name の書き方はいずれも違った形で `$value` 値が入ってくる。
    - `<input name="onamae">` ... 単一の文字列データ。すべての要素で利用可能。
    - `<input name="onamae[]">` ... 配列キーが自動採番される配列データ。複数選択（checkbox, select multiple）以外での利用は推奨しない。
    - `<input name="onamae[50]">` ... 配列キーを指定した配列データ。既存IDの情報を編集するフォーム等で活用。
    - `<input name="onamae[50][first]">` ... 多次元配列のデータになる。複雑な構成のフォーム等で活用。

    ※name が違えば別々にルールが実行されるので、`xxx[50]`, `xxx[90]` はそれぞれルールが実行されるが、`xxx[]`, `xxx[]` は配列にまとまって一度実行されるので、違いに注意。
    ※ `$value` が配列データとして入ってくるのは、空ブラケット `[]` 指定時と、`data-vd-with` 指定時のみ。
    ```php
    <div>
      単一データ<br>
      <input type="text" name="data_a" value="<?= __VALUED('data_a') ?>"><br>
      空ブラケットデータ<br>
      <input type="checkbox" name="data_b[]" value="あいうえお"<?= __CHECKED('data_b', 'あいうえお') ?>>あいうえお<br>
      <input type="checkbox" name="data_b[]" value="かきくけこ"<?= __CHECKED('data_b', 'かきくけこ') ?>>かきくけこ<br>
      配列キー指定データ<br>
      <input type="text" name="data_c[20250101]" value="<?= __VALUED('data_c[20250101]') ?>"><br>
      <input type="text" name="data_c[20251231]" value="<?= __VALUED('data_c[20251231]') ?>"><br>
      多次元配列データ<br>
      <input type="text" name="data_d[50][firstname]" value="<?= __VALUED('data_d[50][firstname]') ?>"><br>
      <input type="text" name="data_d[50][lastname]" value="<?= __VALUED('data_d[50][lastname]') ?>"><br>
      <input type="text" name="data_d[90][firstname]" value="<?= __VALUED('data_d[90][firstname]') ?>"><br>
      <input type="text" name="data_d[90][lastname]" value="<?= __VALUED('data_d[90][lastname]') ?>"><br>
      多次元配列データ（バンドル例）<br>
      <div data-vd-bundle="data_e[50]">
        <input type="text" name="data_d[50][firstname]" value="<?= __VALUED('data_d[50][firstname]') ?>"><br>
        <input type="text" name="data_d[50][lastname]" value="<?= __VALUED('data_d[50][lastname]') ?>"><br>
      </div>
      <div data-vd-bundle="data_e[90]">
        <input type="text" name="data_d[90][firstname]" value="<?= __VALUED('data_d[90][firstname]') ?>"><br>
        <input type="text" name="data_d[90][lastname]" value="<?= __VALUED('data_d[90][lastname]') ?>"><br>
      </div>
    </>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          単一データ<br>
          <input type="text" name="data_a" value="さんぷる"><br>
          <br>
          空ブラケットデータ<br>
          <input type="checkbox" name="data_b[]" value="あいうえお" checked>あいうえお<br>
          <input type="checkbox" name="data_b[]" value="かきくけこ">かきくけこ<br>
          <input type="checkbox" name="data_b[]" value="さしすせそ" checked>さしすせそ<br>
          <br>
          配列キー指定データ<br>
          <input type="text" name="data_c[20250101]" value="営業日"><br>
          <input type="text" name="data_c[20251231]" value="休業日"><br>
          <br>
          多次元配列データ<br>
          <input type="text" name="data_d[50][firstname]" value="太郎"><br>
          <input type="text" name="data_d[50][lastname]" value="山田"><br>
          <input type="text" name="data_d[90][firstname]" value="花子"><br>
          <input type="text" name="data_d[90][lastname]" value="佐藤"><br>
        </div>
    !!! quote ""
        ###### ルール定義に入ってくる $value 値の例
        ```php
        // 単一データ
        $value => 'さんぷる'
        $name => 'data_a'

        // 空ブラケットデータ
        $value => [
          'あいうえお',
          'さしすせそ',
        ]
        $name => 'data_b[]'

        // 配列キー指定データ ※個々の処理となるので注意。
        $value => '営業日'
        $name => 'data_c[20250101]'
        ---
        $value => '休業日'
        $name => 'data_c[20251231]'

        // 多次元配列データ ※個々の処理となるので注意。
        $value => '太郎'
        $name => 'data_d[50][firstname]'
        ---
        $value => '山田'
        $name => 'data_d[50][lastname]'
        ---
        $value => '花子'
        $name => 'data_d[90][firstname]'
        ---
        $value => '佐藤'
        $name => 'data_d[90][lastname]'

        // 多次元配列データ（バンドル例） ※まとめたい場合おすすめ
        $value => [
          'firstname' => '太郎',
          'lastname' => '山田',
        ]
        $name => 'data_e[50]'
        ---
        $value => [
          'firstname' => '佐藤',
          'lastname' => '花子',
        ]
        $name => 'data_e[90]'
        ```

    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip CSRF対策
    #### 入力画面：CSRFトークンの用意
    `<form>`のすぐ下に記述するのが分かりやすくてオススメ。
    ```php
    <input type="hidden" name="_csrf" value="<?= __CSRF_GEN() ?>">
    ```
    #### 最終処理直前：CSRFトークンの認証
    例えばメール送信処理の直前に行う等。
    ```php
    // CSRF対策用のトークン認証
    if(!__CSRF_AUTH($formdata['_csrf'])) {
      http_response_code(400);
      echo 'Unexpected error occurred: CSRF token is invalid';
      exit;
    }
    ```
    #### 最終処理完了後：CSRFトークンクリア
    最終処理が問題なく完了した際にはトークンをクリアすると再送信を防ぐことが出来るので推奨する。
    ```php
    // CSRF対策用のトークンリセット
    __CSRF_CLEAR();
    ```
    尚、上記の関数はすべて、追加の引数を設定することでこれはCSRFトークンの使い分けが可能になる。
    ```php
    __CSRF_GEN('識別キー')
    __CSRF_AUTH('認証したいトークン', '識別キー')
    __CSRF_CLEAR('識別キー')
    ```
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip 複数要素のバンドル化（ひとまとめ）
    同系統の複数要素をひとつのルールでバリデートしたい場合に定義する。ルール名を自由に指定でき、エラーもそのルール名で出力される。
    また、このタグで包括した要素間のフォーカス移動はバリデーションを発火させず、まるで１まとまりの要素のように振る舞う。
    ```php
    <div data-vd-bundle="zip">
      郵便番号<br>
      <input type="text" name="zip1" value="<?= __VALUED('zip1')">
      <input type="text" name="zip2" value="<?= __VALUED('zip2')">
      <!-- <div data-vd-error="zip"></div> ← ここにエラーメッセージがセットされる -->
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div data-vd-bundle="zip">
          郵便番号<br>
          <input type="text" name="zip1" value="980" size="3"> -
          <input type="text" name="zip2" value="0001" size="4">
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['zip'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 入力必須
          if(!(
            strlen((string)$value['zip1']) &&
            strlen((string)$value['zip2'])
          )) return '郵便番号を入力してください。';
          
        };
        ```
        ###### ルール定義に入ってくる $value 値の例（包括してる要素のデータが入ってくる）
        ```php
        $value => [
          'zip1' => '980',
          'zip2' => '0001',
        ]
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip `data-vd-with` で他要素のデータも `$value` に渡す
    配列キーが複雑な構成の場合、ルール中で他の対応する要素を見つけるのに `$formdata` を駆使する必要があるが、フォーム側で `data-vd-with` をセットしておけば `$value` に一緒に入ってくるのでシンプルに扱える。
    この時、指定されたキーには配列キーを含めても含めなくてもOK。`xxx[50]` ならそれだけ、`xxx` ならそのキー全体のデータを配列でセットする。
    ```php {highlight=5}
    <div>
      連絡希望<br>
      <input type="checkbox" name="hope[50]" value="希望する"<?= __CHECKED('希望する')?>>希望する<br>
      電話番号<br>
      <input type="tel" name="tel[50]" value="<?= __VALUED('tel[50]')" data-vd-with="hope[50]">
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          連絡希望<br>
          <input type="checkbox" name="hope[50]" value="希望する" checked>希望する<br>
          <br>
          電話番号<br>
          <input type="tel" name="tel[50]" value="000-1111-2222" data-vd-with="hope[50]">
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['tel'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 入力必須
          if('希望する'===$value['hope']) {
            if(strlen((string)$value['tel'])) return '電話番号を入力してください';
          }
        };
        ```
        ###### ルール定義に入ってくる $value 値の例（複数の要素データが入るので配列キーが付与される）
        ```php
        $value => [
          'hope' => '希望する',
          'tel' => '000-1111-2222',
        ]
        $name => 'tel[50]'
        ```
        ###### ※`data-vd-with` の指定がない場合は値のみ入る。
        ```php
        $value => '000-1111-2222'
        ```
    </div>
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip カスタムルール定義
    要素ごとのルール定義以外に、新たにルールを定義したい場合は `data-vd-error="カスタムルール名"` を明記して、ルール `$rules['カスタムルール名']` を定義することが可能。また、`data-vd-with` でルール定義に渡す要素名をカンマ区切りで複数指定できる。
    ただし、このカスタムルールは基本的に全体 submit 時にエラーメッセージ反映する。特定の要素の発火でカスタムルールのエラーメッセージを反映させたいのであればその要素のルール定義中で `$targets` に 指定の要素の name 値を追加すればOK。
    実質的にグルーピング機能だが、`data-vd-bundle` と違い、submit時のみの発火となる点に注意。
    ```php {highlight=8}
    <div>
      連絡方法<br>
      　<input type="checkbox" name="way[]" value="Eメール"<?= __CHECKED('type', 'Eメール')?>>Eメール<br>
      　<input type="checkbox" name="way[]" value="電話"<?= __CHECKED('type', '電話')?>>電話<br>
      Eメール1：<input type="text" name="email[1]" value="<?= __VALUED('email[1]')">
      Eメール2：<input type="text" name="email[2]" value="<?= __VALUED('email[2]')">
      Eメール3：<input type="text" name="email[3]" value="<?= __VALUED('email[3]')">
      <div data-vd-error="renraku_check" data-vd-with="way,email"></div>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          連絡方法<br>
          　<input type="checkbox" name="way[]" value="Eメール" checked>Eメール<br>
          　<input type="checkbox" name="way[]" value="電話">電話<br>
          <br>
          Eメール1：<input type="text" name="email[1]" value=""><br>
          Eメール2：<input type="text" name="email[2]" value="xxx@xxx.xxx"><br>
          Eメール3：<input type="text" name="email[3]" value=""><br>
          <div data-vd-error="renraku_check" data-vd-with="way,email"></div>
        </div>
    !!! quote ""
        ###### ルール定義例
        ```php
        $rules['renraku_check'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 入力必須
          if('Eメール'===$value['way'] && !count((array)$value['email']))
            return 'Eメール連絡が選択されていますので、Eメールアドレスを１つ以上入力してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => [
          'way' => [
            "Eメール"
          ],
          'email' => [
            '1' => "",
            '2' => "xxx@xxx.xxx",
            '3' => "",
          ],
        ]
        $name => '' // 空欄
        ```
    </div>

    ※ `data-vd-with` を指定せず、`$formdata` を直接参照してのバリデーションでももちろんOKだけど、複雑な階層構造の場合はこっちの方がすっきりするかも。
    ※ `data-vd-with` の仕様としては、指定の name が `$formdata` にあればそれをセット、なければ `$rawdata` から探してセット、という形になる。
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip 要素ごと発火イベントを調整する `data-vd-fire` オプション
    通常、要素のタイプによって `change` や `blur` のイベントで発火されるようになっているが、これを上書き設定が可能。
    ```php
      <input type="text" name="onamae" value="<?= __VALUED('onamae')" data-vd-fire="input,change">
    ```
    `no` を指定することで要素ごとの発火はしないようにできる。ただし、全体 submit 時には実行されるので注意。
    ```php
      <input type="text" name="onamae" value="<?= __VALUED('onamae')" data-vd-fire="no">
    ```
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! example ルール定義関数の解説
    | プログラム                                                      | 解説                                                                                                                                                                                                     |
    | --------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
    | $rules['`ルール名※`'] = function(                               | ルール名は配列キーを外した英数字で指定すること。マッチする name を持つデータがあればそれに対応するルールを実行する。<br>例） `name="colors[]"` → `$rules['color']`、`name="user[50]"` → `$rules['user']` |
    | &nbsp;&nbsp;&nbsp;&nbsp;&$value,                                | 入ってきた要素の値をセットする。この時配列データ（`[]`）やカスタムルールで複数の値を渡す場合は配列等の構造形式で入ってくるので注意。                                                                     |
    | &nbsp;&nbsp;&nbsp;&nbsp;$keys,                                  | 入ってくるルールキーを配列分解して格納したもの。他要素の参照に利用するなどが可能。 |
    | &nbsp;&nbsp;&nbsp;&nbsp;&$targets,                              | フォームにエラー表示を反映させる name が配列で格納される。変更も可能。                                                                                                                                   |
    | &nbsp;&nbsp;&nbsp;&nbsp;&$formdata,                             | 入力されたフォームデータが構造化された状態（=`$_POST`）が入る。 `$rawdata` と連動している。                                                                                                              |
    | &nbsp;&nbsp;&nbsp;&nbsp;&$errors,                               | 全要素のエラーメッセージが格納される。直接編集も可能。                                                                                                                                                   |
    | &nbsp;&nbsp;&nbsp;&nbsp;$options                                | 添付ファイル情報やその他追加情報などが要素ごとにセットされる。                                                                                                                                           |
    | ) {                                                             | &nbsp;                                                                                                                                                                                                   |
    | &nbsp;&nbsp;&nbsp;&nbsp; if(`...`) return '`エラーメッセージ`'; | 引数で入ってきた情報などから値をバリデートして、問題があればエラーメッセージを返す。→ コアプログラム側で `$errors` の該当項目にセットされる。                                                            |
    | }                                                               | &nbsp;                                                                                                                                                                                                   |

    ※`ルール名`とは要素の name 値または `data-vd-error` 値に指定される文字列で、ルール内の判定に利用される（ `$keys` に展開される配列キーを利用するなど）となる情報で、`onamae` や `onamae[50][firstname]` といった文字列のこと。
<!-- prettier-ignore-end -->

ここから

<br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>

```php
  <!-- 配列変数の対応 -->
  <div>
    配送先1：<input type="text" name="address[0]" value="<?= __VALUED('address[0]')"><br>
    配送先2：<input type="text" name="address[1]" value="<?= __VALUED('address[1]')"><br>
    配送先3：<input type="text" name="address[2]" value="<?= __VALUED('address[2]')"><br>
  </div>
  <div>
    緯度：<input type="text" name="pos[lat]" value="<?= __VALUED('pos[lat]')"><br>
    経度：<input type="text" name="pos[lng]" value="<?= __VALUED('pos[lng]')"><br>
  </div>
  <div>
    <div>
      家族1：<br>
      ・年齢：<input type="text" name="family[1][age]" value="<?= __VALUED('family[1][age]')"><br>
      ・体重：<input type="text" name="family[1][weight]" value="<?= __VALUED('family[1][weight]')"><br>
    </div>
    <div>
      家族2：<br>
      ・年齢：<input type="text" name="family[2][age]" value="<?= __VALUED('family[2][age]')"><br>
      ・体重：<input type="text" name="family[2][weight]" value="<?= __VALUED('family[2][weight]')"><br>
    </div>
  </div>
```

<!-- prettier-ignore-start -->
!!! Info 配列変数の対応
    配列変数の定義は可能だが、**空のブラケット `[]` を使っていいのは `checkbox` か `select-multiple` のみ**なので注意。
    ```php
    // ルール定義：$rules['address']
    $value => "青森県八戸市xxx", $keys => ['address', '0']
    # $value === $formdata[$keys[0]][$keys[1]]
    ```
    ```php
    // ルール定義：$rules['address']
    $value => "岩手県盛岡市yyy", $keys => ['address', '1']
    ```
    ```php
    // ルール定義：$rules['address']
    $value => "宮城県仙台市zzz", $keys => ['address', '2']
    ```
    ```php
    // ルール定義：$rules['pos']
    $value => "0.000000", $keys => ['pos', 'lat']
    ```
    ```php
    // ルール定義：$rules['pos']
    $value => "1.111111", $keys => ['pos', 'lng']
    ```
    ```php
    // ルール定義：$rules['family']
    $value => "55", $keys => ['family', '1', 'age']
    ```
    ```php
    // ルール定義：$rules['family']
    $value => "70.5", $keys => ['family', '1', 'weight']
    ```
    ```php
    // ルール定義：$rules['family']
    $value => "61", $keys => ['family', '2', 'age']
    ```
    ```php
    // ルール定義：$rules['family']
    $value => "68.0", $keys => ['family', '2', 'weight']
    ```
    こんなふうにバラバラにデータが入ってきてそれぞれ実行されるため判定が大変なので、次に説明する `data-vd-group` でまとまった変数を扱えるようにする。
<!-- prettier-ignore-end -->

```php
  <!-- 配列変数のグループ化対応 -->
  <div>
    配送先1：<input type="text" name="address[50][0]" value="<?= __VALUED('address[50][0]')"><br>
    配送先2：<input type="text" name="address[50][1]" value="<?= __VALUED('address[50][1]')"><br>
    配送先3：<input type="text" name="address[50][2]" value="<?= __VALUED('address[50][2]')"><br>
    <!-- <div data-vd-error="user[50]"></div> -->
  </div>
  <div>
    緯度：<input type="text" name="pos[50][lat]" value="<?= __VALUED('pos[50][lat]')"><br>
    経度：<input type="text" name="pos[50][lng]" value="<?= __VALUED('pos[50][lng]')"><br>
  </div>
  <div>
    好きな色（複数選択）<br>
    <select name="colors[]" multiple>
      <option value="">－</option>
      <option value="赤"<?= __SELECTED('colors', '赤') ?>></option>
      <option value="青"<?= __SELECTED('colors', '青') ?>></option>
      <option value="黄"<?= __SELECTED('colors', '黄') ?>></option>
    </select>
  </div>
  <div>
    <div>
      家族1：<br>
      ・年齢：<input type="text" name="family[50][1][age]" value="<?= __VALUED('family[50][1][age]')"><br>
      ・体重：<input type="text" name="family[50][1][weight]" value="<?= __VALUED('family[50][1][weight]')"><br>
    </div>
    <div>
      家族2：<br>
      ・年齢：<input type="text" name="family[50][2][age]" value="<?= __VALUED('family[50][2][age]')"><br>
      ・体重：<input type="text" name="family[50][2][weight]" value="<?= __VALUED('family[50][2][weight]')"><br>
    </div>
  </div>
    ...
```

## バリデートで利用できる関数

| 関数                         | 説明                     |
| ---------------------------- | ------------------------ |
| \VD::to_zen($value)          | 全角に変換               |
| \VD::to_han($value)          | 半角に変換               |
| \VD::to_hira($value)         | ひらがなに変換           |
| \VD::to_kata($value)         | カタカナに変換           |
| \VD::to_num($value)          | 半角数字に変換           |
| \VD::is_empty($value)        | 空っぽか                 |
| \VD::is_num($value)          | 数値っぽいか             |
| \VD::is_tel($value)          | 電話番号っぽいか         |
| \VD::is_email($value, false) | E メールアドレスっぽいか |

==他、現行 Validon から探す==

## フローイメージ

### フォーム HTML

<div data-vd-state="all">
  お名前：<input type="text" name="onamae" value="山田 一郎">
  <div data-vd-group="zip">
    郵便番号：
    <input type="text" name="zip1" value="980"> -
    <input type="text" name="zip2" value="0001">
  </div>
  予定１：
  AM <input type="time" name="schedules[1][AM]" value="09:00">
  PM <input type="time" name="schedules[1][PM]" value="13:10"><br>
  予定２：
  AM <input type="time" name="schedules[2][AM]" value="11:30">
  PM <input type="time" name="schedules[2][PM]" value="17:00">
</div>

```php
<div data-vd-state="all">
  お名前：<input type="text" name="onamae" value="<?= __VALUED('onamae') ?>">
  <div data-vd-error="onamae"></div>
  <div data-vd-group="zip">
    郵便番号：
    <input type="text" name="zip1" value="<?= __VALUED('zip1') ?>"> -
    <input type="text" name="zip2" value="<?= __VALUED('zip2') ?>">
    <div data-vd-error="zip"></div>
  </div>
  予定１：<br>
  ・AM <input type="time" name="schedules[1][AM]" value="<?= __VALUED('schedules[1][AM]') ?>"><br>
  ・PM <input type="time" name="schedules[1][PM]" value="<?= __VALUED('schedules[1][PM]') ?>"><br>
  <div data-vd-error="schedules[1]"></div>
  予定２：<br>
  ・AM <input type="time" name="schedules[2][AM]" value="<?= __VALUED('schedules[2][AM]') ?>"><br>
  ・PM <input type="time" name="schedules[2][PM]" value="<?= __VALUED('schedules[2][PM]') ?>"><br>
  <div data-vd-error="schedules[2]"></div>
</div>

<!--
【要素の個別発火時のエラー連動について】
<input name="aaa" data-vd-relay="bbb,ccc[50]">
または
<div data-vd-error="aaa" data-vd-relay="bbb,ccc[50]"></div>
としてエラー表示の反映を連動させることも可能。
</div>
-->
```

<div style="break-before:page"></div>

### ルール定義 PHP

```php
// お名前
//   | $value => '山田 一郎'
//   | $keys  => ['onamae']
$rules['onamae'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  // 全角に変換
  $value = \VD::to_zen($value);
  // 入力必須
  if(\VD::is_empty($value)) return 'お名前を入力してください。';
};

// 郵便番号
//   | $value => ['zip1'=>'980', 'zip2'=>'0001']
//   | $keys  => ['zip']
$rules['zip'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  // 半角数字に変換
  $value['zip1'] = \VD::to_num($value['zip1']);
  $value['zip2'] = \VD::to_num($value['zip2']);
  // 入力必須
  if(
    \VD::is_empty($value['zip1']) ||
    \VD::is_empty($value['zip2'])
  ) return '郵便番号を入力してください。';
};

// 予定
//   | $value => '09:00']
//   | $keys  => ['schedules', '1', 'AM']
$rules['schedules'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  $set = [];
  if('AM'===$keys[2] && explode(':', (string)$value['AM'])[0] > 11) $set[] = 'AM';
  if('PM'===$keys[2] && explode(':', (string)$value['PM'])[0] < 12) $set[] = 'PM';
  // AM/PMのエラーを 'schedules[x]' に集約
  if(!\VD::empty($set))
    $errors['schedules'.$key[1]] = '予定'.$keys[1].'の'.implode('と', $set).'が間違っています';
};

// 全体のエラーがあるか
//   | $value => null
//   | $keys  => ['all']
$rules['all'] = function(&$value, $keys, &$formdata, &$errors, $options)
{
  if(!\VD::is_empty($errors)) return '入力エラーがありますのでご確認ください。';
};
```
