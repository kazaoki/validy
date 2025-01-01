<?php

// error_log(print_r($_POST, true));

global $validations;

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
		$rulesetfile = __DIR__.'/rules/'.$validata['ruleset'].'.php';
		if (file_exists($rulesetfile)) {
			// ルール読み込み
			$validations = [];
			include $rulesetfile;

			// 個別指定の場合
			if(@$validata['set'] || @$validata['name']) {
				;
			}
			// 全体チェックの場合
			else {
				foreach(array_keys($validations) as $rule) {
					$validata = VD::validate($validata, $rule);
				}
			}
			
			// バリデーション対象を決める
			$keys = ()
				? [@$validata['set'] ?: @$validata['name']] // 指定のキーのみチェックする場合
				: array_keys($validations) // 全てチェックする場合
			;
			// バリデーションルールを実行
			foreach($keys as $key) {
				$validata = VD::validate($validata, $key, $set);
			}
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

		global $validations;
		$error_message = '';

		if('/'!==$target_key[0]) {
			// キー文字列がルールキーそのものなら、そのまま実行
			if(isset($validations[$target_key])) {
				$error_message = $validations[$target_key](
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
			$validation = $validations[$target_key];
			foreach($validata['formdata'] as $k => $v) {
				if(preg_match($regex, $k, $matches)) {
					$error_message = $validation(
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
