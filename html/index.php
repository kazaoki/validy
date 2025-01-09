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
          formdata: <?= @json_encode(@array_filter(@$_FORM?:[], function($key){return '_csrf'!==$key;}, ARRAY_FILTER_USE_KEY)) ?>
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
      },
    }).mount('#app');
  </script>
  <style type="text/css">
    aside {
      font-size: 80%;
      float: right;
    }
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

    <aside>
      Validy version <?php include __DIR__.'/assets/validy/VERSION' ?>
    </aside>

    <h1>Validy test</h1>

    <h2>Contact</h2>
    <form action="./confirm.php" method="post" id="app"
      data-validy="./assets/validy/validy.php?rules=contact"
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
    <form action="./confirm2.php" id="app2" data-validy="./assets/validy/validy.php?rules=reminder"><dl>
        <dt><sup>*</sup>Email:</dt>
        <dd><input type="email" name="email"></dd>
      </dl>
      <button>confirm</button>
    </form>

  </main>

</body>

</html>