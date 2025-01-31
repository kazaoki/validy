<?php require __DIR__.'/assets/validy/validy.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="./assets/validy/validy.js"></script>
  <script type="module">
    import * as Vue from 'https://cdn.jsdelivr.net/npm/vue@3.2/dist/vue.esm-browser.js';
    Vue.createApp({
      data() {
        return {
          age_list: [10, 20, 30, 40, 50, 60, 70, 80, 90],
          hopes: 3,
          formdata: <?= @json_encode(@array_filter(@$_POST?:[], function($key){return '_csrf'!==$key;}, ARRAY_FILTER_USE_KEY)) ?>
        };
      },
      mounted() {
        // Vueの場合、Selectの初期値が空文字だと選択されないので、空文字の場合は初期値を設定
        if (!this.formdata.hasOwnProperty('birth_year')) this.formdata.birth_year = '';
        if (!this.formdata.hasOwnProperty('birth_month')) this.formdata.birth_month = '';
        if (!this.formdata.hasOwnProperty('birth_day')) this.formdata.birth_day = '';
        for (let i = 1; i <= this.hopes; i++) {
          if (!this.formdata.hasOwnProperty(`hope_year[${i}]`)) this.formdata[`hope_year[${i}]`] = '';
          if (!this.formdata.hasOwnProperty(`hope_month[${i}]`)) this.formdata[`hope_month[${i}]`] = '';
          if (!this.formdata.hasOwnProperty(`hope_day[${i}]`)) this.formdata[`hope_day[${i}]`] = '';
        }
        if(!this.formdata.colors) this.formdata.colors = [];
      },
      methods: {
        set() {
          const test_data = {
            onamae:          '山田太郎',
            age:             30,
            gender:          'man',
            birth_year:      1980,
            birth_month:     1,
            birth_day:       2,
            zip1:            '980',
            zip2:            '0001',
            tel:             '000-1111-2222',

//            'hope_year[1]':  2025,
//            'hope_month[1]': 1,
//            'hope_day[1]':   10,
//            'hope_year[2]':  2025,
//            'hope_month[2]': 2,
//            'hope_day[2]':   20,
//            'hope_year[3]':  2025,
//            'hope_month[3]': 3,
//            'hope_day[3]':   30,

            'hope_year[1]':  '',
            'hope_month[1]': '',
            'hope_day[1]':   '',
            'hope_year[2]':  '',
            'hope_month[2]': '',
            'hope_day[2]':   '',
            'hope_year[3]':  '',
            'hope_month[3]': '',
            'hope_day[3]':   '',

            hope_year:       [null, 2025],
            hope_month:      [null, 12],
            hope_day:        [null, 31],
          }
          this.formdata = test_data;
        }
      },
    }).mount('#app');
  </script>
  <style type="text/css">
    .vd-loading {
      opacity: .3;
    }
    .vd-validating {
      background: #ff000033;
    }
    .vd-ng {
      background:yellow;
    }
    [data-validy-state-class] {
      display: inline-block;
    }
    form {
      .error, sup {
        color: red;
      }
    }
  </style>
</head>

<body>

  <main>
    <?php include __DIR__.'/navi.php' ?>
    <?php include __DIR__.'/debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>開発用</h2>

    <form action="./confirm.php" method="post" id="app"
      data-validy="./assets/validy/validy.php?rules=dev-contact"
      data-validy-partial=""
      data-validy-loading-formclass="validy-loading"
      data-validy-error-formclass="validy-error"
      data-validy-error-template='<div class="error" aria-live="{ERROR}">{ERROR}</div>'
      data-validy-parent-block-tag="P,DIV,TD,DD"
      data-validy-hook-loaded="data=>console.log({hook:'loaded hook', data, validator_url:this.validator_url})"
      data-validy-hook-before="data=>console.log({hook:'before hook', data})"
      data-validy-hook-validate="data=>console.log({hook:'validate hook', data})"
      data-validy-hook-validated="data=>console.log({hook:'validated hook', data})"
      data-validy-hook-error="data=>console.log({hook:'error hook', data})"
      data-validy-hook-after="data=>console.log({hook:'after hook', data})"
      data-validy-hook-data-validy-class-loading="vd-loading"
      data-validy-hook-data-validy-class-validating="vd-validating"
      data-validy-hook-data-validy-class-ng="vd-ng"
      data-validy-hook-data-validy-class-ok="vd-ok"
    >
      <div style="float:right"><button @click.prevent="set">set</button></div>
      <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token('contact') ?>">
      <dl>
        <dt><sup>*</sup>Name:</dt>
        <dd><input type="text" name="onamae" v-model="formdata.onamae"></dd>
        <dt><sup>*</sup>Age:</dt>
        <dd>
          <select name="age" v-model="formdata.age">
            <option value="">-</option>
            <option v-for="age in age_list" :value="age">{{age}}</option>
          </select>
        </dd>
        <dt><sup>*</sup>Gender:</dt>
        <dd data-validy-state-class="gender">
          <label><input type="radio" name="gender" v-model="formdata.gender" value="man">man</label>
          <label><input type="radio" name="gender" v-model="formdata.gender" value="woman">woman</label>
        </dd>
        <dt><sup>*</sup>Birthday:</dt>
        <dd data-validy-state-class="birth_year">
          <select name="birth_year" v-model="formdata.birth_year">
            <option value="">-</option>
            <option v-for="year in Array.from({length: 100}, (v, k) => k+1920).reverse()" :value="year">{{year}}</option>
          </select>
          <select name="birth_month" v-model="formdata.birth_month" data-validy-set="birth_year">
            <option value="">-</option>
            <option v-for="month in Array.from({length: 12}, (v, k) => k+1)" :value="month">{{month}}</option>
          </select>
          <select name="birth_day" v-model="formdata.birth_day" data-validy-set="birth_year">
            <option value="">-</option>
            <option v-for="day in Array.from({length: 31}, (v, k) => k+1)" :value="day">{{day}}</option>
          </select>
        </dd>
        <dt><sup>*</sup>Zip:</dt>
        <dd data-validy-state-class="zip1">
          <input type="text" name="zip1" v-model="formdata.zip1" maxlength="3" size="3">
          -
          <input type="text" name="zip2" v-model="formdata.zip2" maxlength="4" size="4" data-validy-set="zip1">
        </dd>
        <dt>Tel:</dt>
        <dd>
          <input type="text" name="tel" v-model="formdata.tel">
        </dd>
        <dt><sup>*</sup>Colors:</dt>
        <dd data-validy-state-class="colors">
          <label><input type="checkbox" name="colors[]" v-model="formdata.colors" value="赤"> 赤</label>　　
          <label><input type="checkbox" name="colors[]" v-model="formdata.colors" value="青"> 青</label>　　
          <label><input type="checkbox" name="colors[]" v-model="formdata.colors" value="黄"> 黄</label>
          <div data-validy-error="colors_note"></div>
        </dd>
        <dt>Types:</dt>
        <dd>
          <select name="types[]" v-model="formdata.types" multiple>
            <option value="type1">type1</option>
            <option value="type2">type2</option>
            <option value="type3">type3</option>
          </select>
        </dd>
        <template v-for="i in hopes">
          <dt><sup v-if="1===i">*</sup>Hope{{i}}:</dt>
          <dd :data-validy-state-class="`hope_year[${i}]`">
            <div :data-validy-error="`hope_year[${i}]`"></div>
            <select :name="`hope_year[${i}]`" v-model="formdata[`hope_year[${i}]`]">
              <option value="">-</option>
              <option v-for="year in Array.from({length: 2}, (v, k) => 2025+k)" :value="year">{{year}}</option>
            </select>
            <select :name="`hope_month[${i}]`" v-model="formdata[`hope_month[${i}]`]" :data-validy-set="`hope_year[${i}]`">
              <option value="">-</option>
              <option v-for="month in Array.from({length: 12}, (v, k) => k+1)" :value="month">{{month}}</option>
            </select>
            <select :name="`hope_day[${i}]`" v-model="formdata[`hope_day[${i}]`]" :data-validy-set="`hope_year[${i}]`">
              <option value="">-</option>
              <option v-for="day in Array.from({length: 31}, (v, k) => k+1)" :value="day">{{day}}</option>
            </select>
          </dd>
        </template>
      </dl>
      <button>confirm</button>
    </form>

    <hr>

    <h2>Reminder</h2>
    <form action="./confirm2.php" id="app2" data-validy="./assets/validy/validy.php?rules=dev-reminder"><dl>
        <dt><sup>*</sup>Email:</dt>
        <dd><input type="email" name="email"></dd>
      </dl>
      <button>confirm</button>
    </form>



<hr>
<h2>test</h2>

    <form id="test">
    <input type="text" name="onamae" value="123"><br>
    <input type="hidden" name="items[1]" value="SKU-AAA">
    <input type="hidden" name="items[2]" value="SKU-BBB">
    <input type="hidden" name="items[3]" value="SKU-CCC">
    <input type="hidden" name="items[3][1]" value="SKU-DDD">
    <dd>
        <label><input type="checkbox" name="colors[]" value="赤" checked> 赤</label>
        <label><input type="checkbox" name="colors[]" value="青" checked> 青</label>
        <label><input type="checkbox" name="colors[]" value="黄" checked> 黄</label>
    </dd>
    <select name="hope_year[1]" multiple size=10>
        <option value="">-</option>
        <option value="2025" selected>2025</option>
        <option value="2026">2026</option>
        <option value="2027" selected>2027</option>
        <option value="2028" selected>2028</option>
        <option value="2029">2029</option>
        <option value="2030">2030</option>
    </select>
    <input type="hidden" name="list[MAN][0][onamae]" value="AAA">
    <input type="hidden" name="list[MAN][0][age]" value="10">
    <input type="hidden" name="list[MAN][1][onamae]" value="BBB">
    <input type="hidden" name="list[MAN][1][age]" value="11">
    <input type="hidden" name="list[MAN][2][onamae]" value="CCC">
    <input type="hidden" name="list[MAN][2][age]" value="12">
    <input type="hidden" name="list[WOMAN][0][onamae]" value="aaa">
    <input type="hidden" name="list[WOMAN][0][age]" value="20">
    <input type="hidden" name="list[WOMAN][1][onamae]" value="bbb">
    <input type="hidden" name="list[WOMAN][1][age]" value="21">
    <input type="hidden" name="list[WOMAN][2][onamae]" value="ccc">
    <input type="hidden" name="list[WOMAN][2][age]" value="22">
    <!--
    -->

<script>

const formData = new FormData(document.getElementById('test'));
const data = {};
for (const [name, value] of formData.entries()) {
  // 単数の場合
  if(!name.includes('[')) {
    data[name] = value;
    continue;
  }
  // 複数の場合（配列やオブジェクト）
  const parts = name.replace(/[\]\'\"]/g, '').split('[');
  let pointer = data;
  for (let i=0; i < parts.length; i++) {
    const part = parts[i];
    const next_data_type = (parts[i+1] && parts[i+1].match(/\D+/)) ? {} : [];
    // 数値キーなら: [1]等
    if(part.match(/^\d+$/)) {
      const int_part = parseInt(part);
      if(parts.length===i+1) {
        pointer[int_part] = value;
      } else {
        if(!pointer[int_part]) pointer[int_part] = next_data_type;
        pointer = pointer[int_part];
      }
    }
    // 文字キーなら: ['onamae']等
    else if(part.length){
      if(parts.length===i+1) {
        pointer[part] = value;
      } else {
        if(!pointer[part]) pointer[part] = next_data_type;
        pointer = pointer[part];
      }
    }
    // 空配列なら: []
    else {
      pointer.push(value);
    }
  }
}
//console.log(data);








</script>




</form>

    <section class="doc">
      <h2>ドキュメント</h2>
      <h3>メモ</h3>
      <ul>
        <li>
          <code>data-validy-error</code> 属性で独自のエラー定義が可能<br>
          例：
          <pre>
&lt;input type="checkbox" name="colors[] value="1"&gt;
&lt;input type="checkbox" name="colors[] value="2"&gt;
&lt;input type="checkbox" name="colors[] value="3"&gt;
&lt;div data-validy-error="colors"&gt;&lt;/div&gt; ... (1)
&lt;div data-validy-error="colors[]"&gt;&lt;/div&gt; ... (2)
&lt;div data-validy-error="colors_note"&gt;&lt;/div&gt; ... (3)
</pre>
          ここで、(1)や(2)は通常の自動エラー出力先。どちらかにエラーが出力される。<br>
          (3)は独自のエラー出力先。ルールPHPファイルの <code>$errors['colors_note']</code> にセットすれば出力されるので自由に使ってOK。例えば複雑な構成の要素（多次元配列）の場合はエラーの自動出力先が特定できないため、この方法で手動セットすること。（<code>[]</code>までは自動で付けて探そうとするよ）
        </li>
        <li>
          <code>data-validy-error</code> はロード時のみに自動生成されるため、Vueで要素の増減を動的に行う場合は手動で追加する必要がある。
        </li>
      </ul>
    </section>

  </main>

</body>

</html>