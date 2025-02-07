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
  data-validy="./validy/validy.php?rules=contact"
  data-validy-partial="no"
  data-validy-error-template='<div class="error" aria-live="{ERROR}">{ERROR}</div>'
  data-validy-error-parent-tag="P,DIV,TD,DD"
  data-validy-class-init="vd-init"
  data-validy-class-valid="vd-valid"
  data-validy-class-ng="vd-ng"
  data-validy-class-ok="vd-ok"
  data-validy-hook-ready="data=>console.log()"
  data-validy-hook-before-fetch="data=>console.log({data})"
  data-validy-hook-fetched="data=>console.log({data})"
  data-validy-hook-before-update="data=>console.log({data})"
  data-validy-hook-updated="data=>console.log({data})"
  data-validy-hook-error="data=>console.log({data})"
  data-error-scroll="no"
>
  <table>
    <tr>
      <th>名前</th>
      <td><?= __VALUED('onamae') ?></td>
    </tr>
  </table>
  <div class="submits" data-validy-cloak>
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
<form action="./send.php" method="post" data-validy="./validy/validy.php?rules=contact">
  <?= __HIDDENS() ?>
  <table>
    <tr>
      <th>名前</th>
      <td><?= __VALUED('onamae') ?></td>
    </tr>
  </table>
  <div class="submits" data-validy-cloak>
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
      <input name="onamae" type="text" value="<?= __VALUED('onamae') ?>">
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
        $rules['onamae'] = function(&$value, $name, &$targets, &$formdata, &$errors, $options)
        {
          // 全角に変換
          $value = mb_convert_kana((string)$value, 'ASKV');
          // 入力必須
          if(!strlen((string)$value)) return 'お名前を入力してください。';
        };
        ```
        ###### ルール定義に入ってくる $value 値の例
        ```php
        $value => '山田 一郎'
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
    <div data-validy-bundle="zip">
      郵便番号<br>
      <input type="text" name="zip1" value="<?= __VALUED('zip1')">
      <input type="text" name="zip2" value="<?= __VALUED('zip2')">
      <!-- <div data-validy-error="zip"></div> ← ここにエラーメッセージがセットされる -->
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div data-validy-bundle="zip">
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
!!! tip カスタムルール定義
    要素ごとのルール定義以外に、新たにルールを定義したい場合は `data-validy-error="カスタムルール名"` を明記して、ルール `$rules['カスタムルール名']` を定義することが可能。また、`data-validy-value` でルール定義に渡す要素名をカンマ区切りで複数指定できる。
    ただし、このカスタムルールは全体 submit 時にしかエラーメッセージが表示できないので注意。（特定の要素の発火でカスタムルールのエラーメッセージを反映させたいのであればその要素のルール定義中で `$targets` に 指定の要素の  name 値を追加すればOK）
    ```php {highlight=8}
    <div>
      連絡方法<br>
      　<input type="checkbox" name="way[]" value="Eメール"<?= __CHECKED('type', 'Eメール')?>>Eメール<br>
      　<input type="checkbox" name="way[]" value="電話"<?= __CHECKED('type', '電話')?>>電話<br>
      Eメール1：<input type="text" name="email[1]" value="<?= __VALUED('email[1]')">
      Eメール2：<input type="text" name="email[2]" value="<?= __VALUED('email[2]')">
      Eメール3：<input type="text" name="email[3]" value="<?= __VALUED('email[3]')">
      <div data-validy-error="renraku_check" data-validy-value="way,email"></div>
    </div>
    ```
    <div class="flex">

    !!! quote ""
        ###### フォームイメージ
        <div>
          連絡方法<br>
          　<input type="checkbox" name="way[]" value="Eメール" checked>Eメール<br>
          　<input type="checkbox" name="way[]" value="電話">電話<br>
          Eメール1：<input type="text" name="email[1]" value=""><br>
          Eメール2：<input type="text" name="email[2]" value="xxx@xxx.xxx"><br>
          Eメール3：<input type="text" name="email[3]" value=""><br>
          <div data-validy-error="renraku_check" data-validy-value="way,email"></div>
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
        ```
    </div>

    ※ `data-validy-value` を指定せず、`$formdata` を直接参照してのバリデーションでももちろんOKだけど、複雑な階層構造の場合はこっちの方がすっきりするかも。
    ※ `data-validy-value` の仕様としては、指定の name が `$formdata` にあればそれをセット、なければ `$rawdata` から探してセット、という形になる。
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! tip 要素ごと発火イベントを調整する `data-validy-fire` オプション
    通常、要素のタイプによって `change` や `blur` のイベントで発火されるようになっているが、これを上書き設定が可能。
    ```php
      <input type="text" name="onamae" value="<?= __VALUED('onamae')" data-validy-fire="input,change">
    ```
    `no` を指定することで要素ごとの発火はしないようにできる。ただし、全体 submit 時には実行されるので注意。
    ```php
      <input type="text" name="onamae" value="<?= __VALUED('onamae')" data-validy-fire="no">
    ```
<!-- prettier-ignore-end -->

<!-- prettier-ignore-start -->
!!! example ルール定義関数の解説
    |プログラム|解説|
    |---|---|
    |$rules['`ルール名`'] = function(|ルール名は添字を外した英数字で指定すること。マッチする name を持つデータがあればそれに対応するルールを実行する。<br>例） `name="colors[]"` → `$rules['color']`、`name="user[50]"` → `$rules['user']`|
    |&nbsp;&nbsp;&nbsp;&nbsp;&$value,|入ってきた要素の値をセットする。この時配列データ（`[]`）やカスタムルールで複数の値を渡す場合は配列等の構造形式で入ってくるので注意。|
    |&nbsp;&nbsp;&nbsp;&nbsp;$name,|実際に対応する要素のname値がセットされる。`$rawdata[$name]`することで値にアクセスすることが可能。<br>例） `name="pos[0][lat]"` `$value===$rawdata["pos[0][lat]"]`|
    |&nbsp;&nbsp;&nbsp;&nbsp;&$targets,|フォームにエラー表示を反映させる name が配列で格納される。変更も可能。|
    |&nbsp;&nbsp;&nbsp;&nbsp;&$formdata,|入力されたフォームデータが構造化された状態（=`$_POST`）が入る。 `$rawdata` と連動している。|
    |&nbsp;&nbsp;&nbsp;&nbsp;&$errors,|全要素のエラーメッセージが格納される。直接編集も可能。|
    |&nbsp;&nbsp;&nbsp;&nbsp;$options|添付ファイル情報やその他追加情報などが要素ごとにセットされる。|
    |) { |&nbsp;|
    |&nbsp;&nbsp;&nbsp;&nbsp; if(`...`) return '`エラーメッセージ`';|引数で入ってきた情報などから値をバリデートして、問題があればエラーメッセージを返す。→ コアプログラム側で `$errors` の該当項目にセットされる。|
    |}|&nbsp;|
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
    配列変数の定義は可能だが、**空の添字 `[]` を使っていいのは `checkbox` か `select-multiple` のみ**なので注意。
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
    こんなふうにバラバラにデータが入ってきてそれぞれ実行されるため判定が大変なので、次に説明する `data-validy-group` でまとまった変数を扱えるようにする。
<!-- prettier-ignore-end -->

```php
  <!-- 配列変数のグループ化対応 -->
  <div>
    配送先1：<input type="text" name="address[50][0]" value="<?= __VALUED('address[50][0]')"><br>
    配送先2：<input type="text" name="address[50][1]" value="<?= __VALUED('address[50][1]')"><br>
    配送先3：<input type="text" name="address[50][2]" value="<?= __VALUED('address[50][2]')"><br>
    <!-- <div data-validy-error="user[50]"></div> -->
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

<!-- prettier-ignore-start -->
!!! Info 配列変数のグループ化対応
    グループ名の配列添字は、包括する要素名の最初の添字に追加する必要がある。上記例であれば `[50]` がグループの添字なので `address[0]` は `address[50][0]` とすること。あまりないと思うが `[50][AAA]` とかの多次元の添字の場合は `address[50][AAA][0]` とすること。
    HTML側はごちゃごちゃしてくるが、ルール定義に入ってくる際には添字は消えて各値にアクセス・書き換えしやすくなっているのでご安心を。
    ```php
    // ルール定義：$rules['user']
    $value => [
      'address' => [

      ]
    ], $keys => ['user', '50']
    ```
<!-- prettier-ignore-end -->
