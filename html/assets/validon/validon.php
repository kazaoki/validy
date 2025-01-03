<?php

@session_start();

global $rules;
global $_FORM;

// POST通信ならHTTP生データから$_FORMにフォームデータを読み出す。この時 $_POST のようにキー名が配列に自動変換されないものとする。
// ※つまり <input name="hoge[1][2]"> は $_POST['hgoge']['1']['2'] であるが、$_FORM['hoge[1][2]'] となる。
if ('POST' === @$_SERVER['REQUEST_METHOD']) {
	$_FORM = VD::getFormData();
}

// fetchされてきたらバリデーション実施
if ('application/json' === @$_SERVER['CONTENT_TYPE']) {

	// JSからのデータを取得
	$validata = json_decode(file_get_contents('php://input'), true);
	if(@strlen(@$_GET['ruleset'])) {
		$validata['ruleset'] = @$_GET['ruleset'];
	} else {
		// URLに ruleset クエリがなかったら致命的エラーに
		$validata['fatal'] = 'Validon fatal error: ruleset not defined.';
	}

	// $validata['ruleset'] がファイル名として危険な文字が使われていないかチェックする
	if (preg_match('/[^a-zA-Z0-9_]/', $validata['ruleset'])) {
		$validata['fatal'] = 'Validon fatal error: ruleset contains invalid characters.';
	} else {
		// バリデートを実行する
		$ruleset_file = __DIR__.'/rules/'.$validata['ruleset'].'.php';
		if (file_exists($ruleset_file)) {
			// ルール読み込み
			include_once $ruleset_file;

			// バリデーション実行
			$formdata = $validata['formdata'];
			$errors = VD::validate($formdata, @$validata['name'], @$validata['set']);
			$validata['errors'] = array_merge(@$validata['errors']?:[], $errors);
			$validata['formdata'] = $formdata;

		} else {
			$validata['fatal'] = 'Validon fatal error: ruleset not found.';
		}
	}

	// json返す
	header('Content-Type: application/json');
	echo json_encode($validata);
	exit;
}

/**
 * その他、静的メソッドの定義
 */
class VD
{
	/**
	 * validate
	 * @param array $formdata フォームデータを変数のまま指定（書き換えるので）
	 * @param string $element_name バリデーションの要素名があれば指定
	 * @param string $element_set バリデーション要素のセット名（別ルール）があれば指定
	 * @return array $errors 実行したバリデーションのエラーメッセージ
	 * ---
	 * ex.
	 * $errors = VD::validate($formdata); // 全体チェック
	 * $errors = VD::validate($formdata, 'age'); // 個別指定チェック
	 * $errors = VD::validate($formdata, 'zip2', 'zip1'); // 個別指定チェック＋使用ルール指定
	 */
	public static function validate(&$formdata, $element_name=null, $element_set=null)
	{
		global $rules;
		$errors = [];

		// 個別指定の場合
		if($element_name) {
			if(isset($rules[$element_set ?: $element_name])) {
				// 要素名のままルールが定義されていればそれを実行
				$value = @$formdata[$element_name];
				$error = $rules[$element_set ?: $element_name]($element_name, $value, $formdata, $errors);
				if(@strlen($error)) $errors[$element_set ?: $element_name] = $error;
				$formdata[$element_name] = $value;
			} else {
				// なければ正規表現として定義されてるかもしれないので探して、マッチしたらそれを実行
				foreach(array_keys($rules) as $regex_key) {
					if('/'!==@$regex_key[0]) continue;
					if(preg_match($regex_key, $element_set ?: $element_name, $matches)) {
						$value = @$formdata[$element_name];
						$error = $rules[$regex_key]($element_name, $value, $formdata, $errors, $matches);
						if(@strlen($error)) $errors[$element_set ?: $element_name] = $error;
						$formdata[$element_name] = $value;
					}
				}
			}
		}
		// 全体チェックの場合
		else {
			foreach(array_keys($rules) as $rule_key) {
				// ルールキーが正規表現でない場合
				if('/'!==@$rule_key[0]) {
					$element_name = $rule_key;
					$value = @$formdata[$element_name];
					$error = $rules[$rule_key]($element_name, $value, $formdata, $errors);
					if(@strlen($error)) $errors[$element_name] = $error;
					$formdata[$element_name] = $value;
				}
				// ルールキーが正規表現の場合、マッチする要素を実行
				else {
					$regex_key = $rule_key;
					foreach(array_keys($formdata) as $element_name) {
						if(preg_match($regex_key, $element_name, $matches)) {
							$value = @$formdata[$element_name];
							$error = $rules[$regex_key]($element_name, $value, $formdata, $errors, $matches);
							if(@strlen($error)) $errors[$element_name] = $error;
							$formdata[$element_name] = $value;
						}
					}
				}
			}
		}
		return $errors;
	}

	/**
	 * getFormData
	 */
	public static function getFormData()
	{
		$rawInput = file_get_contents('php://input');
		$formdata = [];
		foreach (explode('&', $rawInput) as $pair) {
			$keyValue = explode('=', $pair, 2);
			if (count($keyValue) === 2) {
				$key = urldecode($keyValue[0]);
				$value = urldecode($keyValue[1]);
				$formdata[$key] = $value;
			}
		}
		var_dump($formdata);
		error_log(print_r($formdata, 1));

		return $formdata;
	}

	/**
	 * checked
	 */
	public static function checked($value)
	{
		return ' checked';
	}

	/**
	 * selected
	 */
	public static function selected($value)
	{
		return ' selected';
	}

	/**
	 * HTML escape
	 */
	public static function h($string)
	{
		return htmlspecialchars($string?:'', ENT_QUOTES, 'UTF-8');
	}

	/**
	 * CSRF対策のセッションを作成
	 */
	public static function csrf($session_key)
	{
		if(@$_SESSION['csrf'][$session_key]) return $_SESSION['csrf'][$session_key];
		$csrf_token = bin2hex(random_bytes(32));
		$_SESSION['csrf'][$session_key] = $csrf_token;
		return $csrf_token;
	}

	/**
	 * hiddenを全て出力
	 */
	public static function hiddens($form)
	{
		$hiddens = '';
		foreach($form as $key => $value) {
			$hiddens .= '<input type="hidden" name="'.self::h($key).'" value="'.self::h($value).'">'."\n";
		}
		return $hiddens;
	}
}
