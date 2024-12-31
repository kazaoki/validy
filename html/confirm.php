
まだ

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>
</head>
<body>

<main>

<h1>validon2 test</h1>

<h2>Contact</h2>
<form action="./confirm.php" id="app"
  data-validon="./assets/validon/validon.php?type=contact"
>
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
<button>send</button>
</form>
<hr>

<h2>Reminder</h2>
<form action="./confirm2.php" id="app2"
  data-validon="./assets/validon/validon.php?type=reminder"
>
<dl>
  <dt>Email:</dt>
  <dd><input type="email" name="email"></dd>
</dl>
<button>send</button>
</form>

</main>

</body>
</html>
