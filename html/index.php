<?php require __DIR__ . '/assets/validon/validon.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
  <script src="./assets/validon/validon.js"></script>
  <script type="module">
    import * as Vue from 'https://cdn.jsdelivr.net/npm/vue@3.2/dist/vue.esm-browser.js';
    Vue.createApp({
      data() {
        return {
          age_list: [10, 20, 30, 40, 50, 60, 70, 80, 90],
          hopes: 3,
        };
      },
    }).mount('#app');
  </script>
  <style type="text/css">.error,sup{color:red}</style>
</head>

<body>

  <main>

    <h1>validon2 test</h1>

    <h2>Contact</h2>
    <form action="./confirm.php" id="app"
      data-validon="./assets/validon/validon.php?rule=contact"
      data-validon-partial=""
      data-validon-loading-formclass="validon-loading"
      data-validon-error-formclass="validon-error"
      data-validon-error-template='<div class="error" aria-live="{ERROR}">{ERROR}</div>'
      data-validon-error-scroll-ms="200"
      data-validon-hook-loaded="data=>console.log({hook:'loaded hook', data})"
      data-validon-hook-before="data=>console.log({hook:'before hook', data})"
      data-validon-hook-validate="data=>console.log({hook:'validate hook', data})"
      data-validon-hook-validated="data=>console.log({hook:'validated hook', data})"
      data-validon-hook-error="data=>console.log({hook:'error hook', data})"
      data-validon-hook-after="data=>console.log({hook:'after hook', data})"
      data-validon-parent-block-tag="P,DIV,TD,DD"
    >
      <dl>
        <dt><sup>*</sup>Name:</dt>
        <dd><input type="text" name="onamae"></dd>
        <dt><sup>*</sup>Age:</dt>
        <dd>
          <select name="age">
            <option value="">-</option>
            <option v-for="age in age_list" :value="age">{{age}}</option>
          </select>
        </dd>
        <dt><sup>*</sup>Gender:</dt>
        <dd>
          <label><input type="radio" name="gender" value="man">man</label>
          <label><input type="radio" name="gender" value="woman">woman</label>
        </dd>
        <dt><sup>*</sup>Birthday:</dt>
        <dd>
          <select name="birth_year" data-validon-group="birthday">
            <option value="">-</option>
            <option v-for="year in Array.from({length: 100}, (v, k) => k+1920).reverse()" :value="year">{{year}}</option>
          </select>
          <select name="birth_month" data-validon-group="birthday">
            <option value="">-</option>
            <option v-for="month in Array.from({length: 12}, (v, k) => k+1)" :value="month">{{month}}</option>
          </select>
          <select name="birth_day" data-validon-group="birthday">
            <option value="">-</option>
            <option v-for="day in Array.from({length: 31}, (v, k) => k+1)" :value="day">{{day}}</option>
          </select>
        </dd>
        <dt><sup>*</sup>Zip:</dt>
        <dd>
          <input type="text" name="zip1" maxlength="3" size="3" data-validon-group="zip">
          -
          <input type="text" name="zip2" maxlength="4" size="4" data-validon-group="zip">
        </dd>
        <dt>Tel:</dt>
        <dd>
          <input type="text" name="tel">
        </dd>
        <v-template v-for="i in hopes">
          <dt>Hope{{i}}:</dt>
          <dd>
            <select :name="`hope_year[${i}]`" :data-validon-group="`hopedate_${i}`">
              <option value="">-</option>
              <option v-for="year in Array.from({length: 100}, (v, k) => k+1920).reverse()" :value="year">{{year}}</option>
            </select>
            <select :name="`hope_month[${i}]`" :data-validon-group="`hopedate_${i}`">
              <option value="">-</option>
              <option v-for="month in Array.from({length: 12}, (v, k) => k+1)" :value="month">{{month}}</option>
            </select>
            <select :name="`hope_day[${i}]`" :data-validon-group="`hopedate_${i}`">
              <option value="">-</option>
              <option v-for="day in Array.from({length: 31}, (v, k) => k+1)" :value="day">{{day}}</option>
            </select>
          </dd>
        </v-template>









      </dl>
      <button>send</button>
    </form>
    <hr>

    <h2>Reminder</h2>
    <form action="./confirm2.php" id="app2" data-validon="./assets/validon/validon.php?rule=reminder"><dl>
        <dt><sup>*</sup>Email:</dt>
        <dd><input type="email" name="email"></dd>
      </dl>
      <button>send</button>
    </form>

  </main>

</body>

</html>