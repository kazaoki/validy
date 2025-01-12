<?php require __DIR__.'/../assets/validy/validy.php' ?>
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
          max_join_number: 3,
          event_list: ['イベント１', 'イベント２', 'イベント３', 'イベント４', 'イベント５'],
          formdata: <?= @json_encode(@array_filter(@$_FORM?:[], function($key){return '_csrf'!==$key;}, ARRAY_FILTER_USE_KEY)) ?>
        };
      },
      methods: {
        add(i) {
          // this.formdata.join の i 位置に挿入
          this.formdata.join.splice(i, 0, '');
        
        },
        del(i) {
          
        }
      },
      mounted() {
        if(!this.formdata.join) {
          this.formdata.join = [];
        }
//        // Vueの場合、Selectの初期値が空文字だと選択されないので、空文字の場合は初期値を設定
//        if (!this.formdata.hasOwnProperty('birth_year')) this.formdata.birth_year = '';
//        if (!this.formdata.hasOwnProperty('birth_month')) this.formdata.birth_month = '';
//        if (!this.formdata.hasOwnProperty('birth_day')) this.formdata.birth_day = '';
//        for (let i = 1; i <= this.hopes; i++) {
//          if (!this.formdata.hasOwnProperty(`hope_year[${i}]`)) this.formdata[`hope_year[${i}]`] = '';
//          if (!this.formdata.hasOwnProperty(`hope_month[${i}]`)) this.formdata[`hope_month[${i}]`] = '';
//          if (!this.formdata.hasOwnProperty(`hope_day[${i}]`)) this.formdata[`hope_day[${i}]`] = '';
//        }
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
    <?php include __DIR__.'/../navi.php' ?>
    <?php include __DIR__.'/../debug.php' ?>
    <h1>Validy test</h1>
    <hr>
    <h2>Vueフォーム</h2>

    <form action="./send.php" method="post" id="app" data-validy="./assets/validy/validy.php?rules=vue">
      <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token('vue') ?>">
      <dl>
        <dt><sup>*</sup>参加者：</dt>
        <dd>
            <template v-for="i in max_join_number" :key="i">
            <div>
              {{i}}. <input type="text" :name="`join_name[${i}]`" v-model="formdata[`join_name[${i}]`]">
              <button type="button" @click="add(i)">追加</button>
              <button type="button" @click="del(i)">削除</button>
            </div>
          </template>
        </dd>
      </dl>
      <button>confirm</button>
    </form>

  </main>

</body>

</html>