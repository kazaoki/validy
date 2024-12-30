<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>

  <script src="./vd2.js"></script>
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

<form action="" id="app">

<dl>
  <dt>Name:</dt>
  <dd><input type="text" name="onamae"></dd>
  <dt>Age:</dt>
  <dd>
    <select>
      <option value="">-</option>
      <option v-for="age in age_list" :value="age">{{age}}</option>
    </select>
  </dd>
  <dt>gender:</dt>
  <dd>
    <label><input type="radio" name="gender" value="man">man</label>
    <label><input type="radio" name="gender" value="woman">woman</label>
  </dd>
</dl>

</form>

</main>

</body>
</html>
