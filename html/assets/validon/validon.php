<?php

// error_log(print_r($_POST, true));

global $validations;

// fetchされてきたら
if ('application/json' === @$_SERVER['CONTENT_TYPE']) {

	// JSからのデータを取得
	$validata = json_decode(file_get_contents('php://input'), true);
	if(strlen(@$_GET['rule'])) {
		$validata['rule'] = @$_GET['rule'];
	} else {
		// URLに rule クエリがなかったら致命的エラーに
		$validata['fatal'] = 'Validon fatal error: rule not defined.';
	}

	error_log('rule = ' . @$_GET['rule']);
	error_log(print_r($validata, true));

	// $validata['rule'] がファイル名として危険な文字が使われていないかチェックする
	if (preg_match('/[^a-zA-Z0-9_]/', $validata['rule'])) {
		$validata['fatal'] = 'Validon fatal error: rule contains invalid characters.';
	} else {
		// バリデートを実行する
		$rulefile = __DIR__.'/rules/'.$validata['rule'].'.php';
		if (file_exists($rulefile)) {
			// ルール読み込み
			$validations = [];
			include $rulefile;
			// バリデーション対象を決める
			$keys = (@$validata['group'] ?: @$validata['name'])
				? [@$validata['group'] ?: @$validata['name']] // 指定のキーのみチェックする場合
				: array_keys($validations) // 全てチェックする場合
			;
			// バリデーションルールを実行
			foreach($keys as $key) {
				$validata = VD::validate($validata, $key);
			}
		} else {
			$validata['fatal'] = 'Validon fatal error: rule not found.';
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
	public static function validate(&$validata, $key)
	{

		global $validations;
		$error_message = '';

		if(isset($validations[$key])) {
			// キー文字列がルールキーそのものなら、そのまま実行
			$error_message = $validations[$key](
				$validata['formdata'][$key],
				$validata['formdata'],
				$validata['errors'],
				null,
			);
		} else {
			// なければ正規表現キーにマッチするものを探して実行
			foreach($validations as $pattern => $validation) {
				if('/'===$pattern[0] && preg_match($pattern, $key, $matches)) {
					$error_message = $validation(
						// null, // 関連するデータが持ってこれたらいいのだけど・・
						$validata['formdata'],
						$validata['errors'],
						$matches,
					);
				}
			}
		}
		if(@strlen($error_message)) {
			$validata['errors'][$key] = $error_message;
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
