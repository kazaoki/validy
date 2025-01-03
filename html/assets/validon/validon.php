<?php

// error_log(print_r($_POST, true));

global $rules;

// fetchされてきたら
if ('application/json' === @$_SERVER['CONTENT_TYPE']) {

	// JSからのデータを取得
	$validata = json_decode(file_get_contents('php://input'), true);
	if(strlen(@$_GET['ruleset'])) {
		$validata['ruleset'] = @$_GET['ruleset'];
	} else {
		// URLに ruleset クエリがなかったら致命的エラーに
		$validata['fatal'] = 'Validon fatal error: ruleset not defined.';
	}

	error_log('ruleset = ' . @$_GET['ruleset']);
	error_log(print_r($validata, true));

	// $validata['ruleset'] がファイル名として危険な文字が使われていないかチェックする
	if (preg_match('/[^a-zA-Z0-9_]/', $validata['ruleset'])) {
		$validata['fatal'] = 'Validon fatal error: ruleset contains invalid characters.';
	} else {
		// バリデートを実行する
		$ruleset_file = __DIR__.'/rules/'.$validata['ruleset'].'.php';
		if (file_exists($ruleset_file)) {
			// ルール読み込み
			$rules = [];
			include $ruleset_file;

			// 個別指定の場合
			if(@$validata['name']) {
				$element_name = @$validata['set'] ?: $validata['name'];
				if(isset($rules[$element_name])) {
					// 要素名のままルールが定義されていればそれを実行
					// TODO: ↓あとでまとめる
					$value = @$validata['formdata'][$validata['name']];
					$formdata = @$validata['formdata'];
					$errors = @$validata['errors'];
					$error_message = $rules[$element_name]($value, $formdata, $errors);
					$validata['formdata'] = $formdata;
					$validata['formdata'][$validata['name']] = $value;
					$validata['errors'] = $errors;
					if(@strlen($error_message)) $validata['errors'][$element_name] = $error_message;
				} else {
					// なければ正規表現として定義されてるかもしれないので探す
					foreach(array_keys($rules) as $regex_key) {
						if('/'!==@$regex_key[0]) continue;
						if(preg_match($regex_key, $element_name, $matches)) {
							// マッチしたらそれを実行
							// TODO: ↓あとでまとめる
							$value = @$validata['formdata'][$validata['name']];
							$formdata = @$validata['formdata'];
							$errors = @$validata['errors'];
							$error_message = $rules[$regex_key]($value, $formdata, $errors, $matches);
							$validata['formdata'] = $formdata;
							$validata['formdata'][$validata['name']] = $value;
							$validata['errors'] = $errors;
							if(@strlen($error_message)) $validata['errors'][$element_name] = $error_message;
						}
					}
				}

			}
			// 全体チェックの場合
			else {
				//TODO:
				// foreach(array_keys($rules) as $rule_key) {
				// 	// $validata = VD::validate($validata, $rule);
				// 	// ルールキーが正規表現の場合
				// 	if('/'===@$rule_key[0]) {
				// 		$validata = VD::validate($validata, $rule_key, $rules[$rule_key]);
				// 	}
				// 	// ルールキーが正規表現の場合
				// 	else {
				// 		;
				// 	}
				// }
			}
			
			// // バリデーション対象を決める
			// $keys = ()
			// 	? [@$validata['set'] ?: @$validata['name']] // 指定のキーのみチェックする場合
			// 	: array_keys($rules) // 全てチェックする場合
			// ;
			// // バリデーションルールを実行
			// foreach($keys as $key) {
			// 	$validata = VD::validate($validata, $key, $set);
			// }
		} else {
			$validata['fatal'] = 'Validon fatal error: ruleset not found.';
		}
	}

	// json返す
	header('Content-Type: application/json');
	echo json_encode($validata);
	exit;
}


class VD
{
	/**
	 * validate
	 */
	public static function validate(&$validata, $target_key, $rule)
	{

		global $rules;
		$error_message = '';

		if('/'!==$target_key[0]) {
			// キー文字列がルールキーそのものなら、そのまま実行
			if(isset($rules[$target_key])) {
				$error_message = $rules[$target_key](
					$validata['formdata'][$target_key],
					$validata['formdata'],
					$validata['errors'],
					null,
				);
				if(@strlen($error_message)) {
					$validata['errors'][$target_key] = $error_message;
				}
			}
		} else {
			// なければ正規表現キーにマッチする要素を探して実行
			$regex = $target_key;
			$rule = $rules[$target_key];
			foreach($validata['formdata'] as $k => $v) {
				if(preg_match($regex, $k, $matches)) {
					$error_message = $rule(
						$v,
						$validata['formdata'],
						$validata['errors'],
						$matches,
					);
					if(@strlen($error_message)) {
						$validata['errors'][$k] = $error_message;
					}
				}
			}
		}

		return $validata;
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
}
