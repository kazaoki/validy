<?php

@session_start(); // for csrf token

global $rules;
global $_FORM;

// POST通信ならHTTP生データから$_FORMにフォームデータを読み出す。この時 $_POST のようにキー名が配列に自動変換されないものとする。
// ※つまり <input name="hoge[1][2]"> は $_POST['hgoge']['1']['2'] であり $_FORM['hoge[1][2]'] でもある。
if ('POST'===@$_SERVER['REQUEST_METHOD']) {
	$_FORM = \VD::getFormData();
}

// fetchされてきたらバリデーション実施
if ('application/json' === @$_SERVER['CONTENT_TYPE']) {

	// JSからのデータを取得
	$validata = json_decode(file_get_contents('php://input'), true);
	if(@strlen(@$_GET['rules'])) {
		$validata['rules'] = @$_GET['rules'];
	} else {
		// URLに rules クエリがなかったら致命的エラーに
		$validata['fatal'] = 'Validy fatal error: rules not defined.';
	}

	// $validata['rules'] がファイル名として危険な文字が使われていないかチェックする
	if (preg_match('/[^a-zA-Z0-9_]/', $validata['rules'])) {
		$validata['fatal'] = 'Validy fatal error: rules contains invalid characters.';
	} else {
		// バリデートを実行する
		$rules_file = __DIR__.'/rules/'.$validata['rules'].'.php';
		if (file_exists($rules_file)) {
			// ルール読み込み
			include_once $rules_file;

			// 値の前後トリム除去（全角などの空白文字も対象）
			$formdata = $validata['formdata'];
			foreach($formdata as $key=>$value) {
				$formdata[$key] = preg_replace('/^\s+|\s+$/u', '', $value);
			}

			// バリデーション実行
			$errors = \VD::validate($formdata, @$validata['name'], @$validata['set']);
			$validata['errors'] = array_merge(@$validata['errors']?:[], $errors);
			$validata['formdata'] = $formdata;

		} else {
			$validata['fatal'] = 'Validy fatal error: rules not found.';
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
	 * Validate data
	 * 
	 * @param array $formdata フォームデータを変数のまま指定（書き換えるので）
	 * @param string $element_name バリデーションの要素名があれば指定
	 * @param string $element_set バリデーション要素のセット名（別ルール）があれば指定
	 * @return array $errors 実行したバリデーションのエラーメッセージ
	 * ---
	 * ex.
	 * $errors = \VD::validate($formdata); // 全体チェック
	 * $errors = \VD::validate($formdata, 'age'); // 個別指定チェック
	 * $errors = \VD::validate($formdata, 'zip2', 'zip1'); // 個別指定チェック＋使用ルール指定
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
	 * Get formdata
	 * 
	 * @return array $formdata フォームデータを連想配列で返す
	 * ---
	 * ex.
	 * $_FORM = \VD::getFormData();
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
		return $formdata;
	}

	/**
	 * HTML escape
	 * 
	 * @param string $string エスケープしたい文字列
	 * ---
	 * ex.
	 * <?= \VD::h($_FORM['onamae']) ?>
	 */
	public static function h($string)
	{
		return htmlspecialchars($string?:'', ENT_QUOTES, 'UTF-8');
	}

	/**
	 * CSRFトークンを作成して出力
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token() ?>">
	 */
	public static function gen_csrf_token($form_slug='form')
	{
		if(@$_SESSION['_csrf_token'][$form_slug]) return $_SESSION['_csrf_token'][$form_slug];
		$csrf_token = bin2hex(random_bytes(32));
		$_SESSION['_csrf_token'][$form_slug] = $csrf_token;
		return $csrf_token;
	}

	/**
	 * CSRFトークンが有効かチェック
	 * 
	 * @param string $csrf_token フォームから送られてきたトークン
	 * ---
	 * ex.
	 * if(\VD::check_csrf_token($_FORM['_csrf'], 'contact')) die('CSRF token is invalid');
	 */
	public static function check_csrf_token($csrf_token, $form_slug='form')
	{
		return @$_SESSION['_csrf_token'][$form_slug]===$csrf_token;
	}

	/**
	 * hiddenを全て出力
	 * 
	 * @param array $form フォームデータ
	 * ---
	 * ex.
	 * <?= \VD::hiddens($_FORM) ?>
	 */
	public static function hiddens($form)
	{
		$hiddens = '';
		foreach($form as $key=>$value) {
			$hiddens .= '<input type="hidden" name="'.self::h($key).'" value="'.self::h($value).'">'."\n";
		}
		return $hiddens;
	}
}
