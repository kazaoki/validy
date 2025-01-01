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
          form_data: new Object(),
          age_list: [10, 20, 30, 40, 50, 60, 70, 80, 90],
        };
      },
    }).mount('#app');
  </script>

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
    >
      <dl>
        <dt>Name:</dt>
        <dd><input type="text" name="onamae"></dd>
        <dt>Age:</dt>
        <dd>
          <select name="age">
            <option value="">-</option>
            <option v-for="age in age_list" :value="age">{{age}}</option>
          </select>
        </dd>
        <dt>Gender:</dt>
        <dd>
          <label><input type="radio" name="gender" value="man">man</label>
          <label><input type="radio" name="gender" value="woman">woman</label>
        </dd>
        <dt>Birthday:</dt>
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
          <div data-validon-error="birthday" class="error"></div>
        </dd>
        <dt>Zip:</dt>
        <dd>
          <input type="text" name="zip1" maxlength="3" size="3" data-validon-group="zip">
          -
          <input type="text" name="zip2" maxlength="4" size="4" data-validon-group="zip">
          <div data-validon-error="zip" class="error"></div>
        </dd>
      </dl>
      <button>send</button>
    </form>
    <hr>

    <h2>Reminder</h2>
    <form action="./confirm2.php" id="app2" data-validon="./assets/validon/validon.php?rule=reminder"><dl>
        <dt>Email:</dt>
        <dd><input type="email" name="email"></dd>
      </dl>
      <button>send</button>
    </form>

  </main>

</body>

</html>