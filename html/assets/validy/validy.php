<?php

@session_start(); // for CSRF token

// global $rules;
// global $_POST_FLAT;

// // POST通信なら $_POST からキーを平坦化（多次元→１次元）した $_POST_FLAT を用意。
// // ※つまり <input name="hoge[1]['2']"> は $_POST['hgoge'][1]['2'] = $_POST_FLAT['hoge[1][\'2\']'] となる。
// if ('POST'===@$_SERVER['REQUEST_METHOD']) {
// 	$_flat_func = function($array, $prefix='') use(&$_flat_func) {
// 		$result = [];
// 		foreach ($array as $key => $value) {
// 			$fullKey = $prefix==='' ? $key : $prefix.'['.$key.']';
// 			if (is_array($value)) {
// 				$result += $_flat_func($value, $fullKey);
// 			} else {
// 				$result[$fullKey] = $value;
// 			}
// 		}
// 		return $result;
// 	};
// 	$_POST_FLAT = $_flat_func($_POST);
// }

/**
 * JSからのバリデーション開始
 */
if(!debug_backtrace()) { // require や include されてきた場合は無視

	// JSからAjaxとしてのPOSTリクエストでなければ 400 エラーで終了
	if('ajax-validate'!==@$_POST['mode']) {
		header('Content-Type: application/json');
		http_response_code(400);
		echo json_encode(['status'=>'error']);
		exit;
	}

error_log(print_r($_POST,1));
// error_log(print_r($_POST_FLAT,1));

	$_VD = [];
	try {

		// URLに rules クエリがなかったらNG。
		if(@strlen(@$_GET['rules'])) {
			$_VD['rule_file'] = @$_GET['rules'];
		} else {
			throw new \Exception('rules not defined.');
		}

		// rules クエリ がファイル名として危険な文字が使われてたらNG
		if(preg_match('/[^a-zA-Z0-9_\-]/', $_VD['rule_file'])) {
			throw new \Exception('rules contains invalid characters.');
		}

		// ルールファイル読み込みに失敗したらNG
		$rules_filepath = __DIR__.'/rules/'.$_VD['rule_file'].'.php';
		if(!file_exists($rules_filepath)) throw new \Exception('rules not found.');
		include_once $rules_filepath;

		// 受信データのデコード/パース/整理
		$formdata = [];
		$rawdata = [];
		foreach (explode('&', @$_POST['encoded_formdata']) as $pair) {
			$parts = explode('=', $pair, 2);
			$key = urldecode($parts[0]);
			$key_pure = preg_replace('/\[.*$/', '', $key);
			$value = isset($parts[1]) ? urldecode($parts[1]) : null;
			parse_str($pair, $_data);
			$formdata = array_merge_recursive($formdata, $_data);
			$rawdata[$key] = &\VD::get_reference_by_key_path($formdata, $key);
		}

		if(isset($formdata['_vd_uses'])) {
			$_VD['uses'] = json_decode($formdata['_vd_uses'], true);
			unset($formdata['_vd_uses']);
		}

		// 値の前後トリム除去（全角などの空白文字も対象）
		array_walk_recursive($formdata, function(&$item) {
			$item = preg_replace('/^\s+|\s+$/u', '', $item);
		});

		// バリデーション実行
		$vd = new \VD($formdata, $rules, @$_VD['uses']);
		$vd->doValidation();
		$_VD['formdata'] = $vd->getFormdata();
		$_VD['errors'] = $vd->getErorrs();
		// $_VD['errors'] = array_merge(@$_VD['errors']?:[], $errors);

	} catch (\Exception $e) {
		$_VD['fatal'] = 'Validy fatal error: '.$e->getMessage();
	}

// json返す
// $_VD['forms'] = \VD::toFlattedArray($forms); // フラット化してセット

// $_VD['fatal'] = '暫定!';
// error_log(print_r($_VD,1));

// sleep(1); // テスト用に1秒待つ

	header('Content-Type: application/json');
	echo json_encode($_VD);

	exit;
}

/**
 * その他、静的メソッドの定義
 */
class VD
{
	private $formdata = [];
	private $rules = [];
	private $uses = [];
	private $errors = [];

	// コンストラクタ
	public function __construct(array $formdata, array $rules, array $uses=null)
	{
		$this->formdata = $formdata;
		$this->rules = $rules;
		$this->uses = $uses;
		$this->errors = [];
	}

	// Getter
	public function getFormdata() { return $this->formdata; }
	public function getErorrs() { return $this->errors; }

	// バリデーション実行
	public function doValidation()
	{
// error_log(print_r($this->formdata,1));
// error_log(print_r($this->rules,1));
// $rules['onamae'] = function (&$value, $name, &$formdata, &$errors)

		foreach($this->rules as $rulekey=>$func) {
			;
			// error_log(print_r($rulekey,1));
			// error_log(print_r($this->uses,1));

			if(isset($this->formdata[$rulekey])) {
				// 通常要素の場合
				error_log('111111');
				$func($this->formdata[$rulekey], '??', $this->formdata, $this->errors);
				
				
				
				;
			} else if(isset($this->uses[$rulekey])) {
				// use 指定の要素の場合
				error_log('222222222');
				;
			}
		}


		
	}










	/**
	 * Validate data
	 * 
	 * @param array $forms フォームデータ
	 * @param array $rules ルールセット
	 * @param array $errors エラーデータ
	 * @param array $uses グループ指定
	 * ---
	 * ex.
	 * $errors = \VD::validation($forms, $rules, $errors, $uses);
	 */
	// public static function validate(&$forms, $groups=null)
	// {
	// 	global $forms;
	// 	global $errors;
	// 	global $rules;
	// 	$errors = [];

	// 	foreach(array_keys($rules) as $rule_key) {
	// 		if(isset($groups[$rule_key]) && is_array($groups[$rule_key])) {
	// 			// グループ指定
	// 			$values = [];
	// 			foreach ($groups[$rule_key] as $key) {
	// 				$raw_key = preg_replace('/\[.*$/', '', $key); // `[`以降を削除
	// 				if(!isset($values[$raw_key])) $values[$raw_key] = &$forms[$raw_key];
	// 			}
	// 			$errors[$rule_key] = $rules[$rule_key]($values);
				
	// 		} else {
	// 			// 単独指定
	// 			$value = &$forms[$rule_key];
	// 			$errors[$rule_key] = $rules[$rule_key]($value);
	// 		}
	// 	}

// error_log(print_r($forms, true));
// error_log(print_r($errors, true));


	// 	// 個別指定の場合
	// 	if($target_name) {
	// 		if(isset($rules[$target_set]) || isset($rules[$target_name])) {
	// 			// 要素名のままルールが定義されていればそれを実行
	// 			$value = @$forms[$target_name];
	// 			$error = $rules[$target_set ?: $target_name]($target_name, $value, $forms, $errors);
	// 			if(@strlen($error)) $errors[$target_set ?: $target_name] = $error;
	// 			$forms[$target_name] = $value;
	// 		} else {
	// 			// なければ正規表現として定義されてるかもしれないので探して、マッチしたらそれを実行
	// 			foreach(array_keys($rules) as $regex_key) {
	// 				if('/'!==@$regex_key[0]) continue;
	// 				if(preg_match($regex_key, $target_set ?: $target_name, $matches)) {
	// 					$value = @$forms[$target_name];
	// 					$error = $rules[$regex_key]($target_name, $value, $forms, $errors, $matches);
	// 					if(@strlen($error)) $errors[$target_set ?: $target_name] = $error;
	// 					$forms[$target_name] = $value;
	// 				}
	// 			}
	// 		}
	// 	}
	// 	// 全体チェックの場合
	// 	else {
	// 		foreach(array_keys($rules) as $rule_key) {
	// 			// ルールキーが正規表現でない場合
	// 			if('/'!==@$rule_key[0]) {
	// 				$target_name = $rule_key;
	// 				$value = @$forms[$target_name];
	// 				$error = $rules[$rule_key]($target_name, $value, $forms, $errors);
	// 				if(@strlen($error)) $errors[$target_name] = $error;
	// 				$forms[$target_name] = $value;
	// 			}
	// 			// ルールキーが正規表現の場合、マッチする要素を実行
	// 			else {
	// 				$regex_key = $rule_key;
	// 				foreach(array_keys($forms) as $target_name) {
	// 					if(preg_match($regex_key, $target_name, $matches)) {
	// 						$value = @$forms[$target_name];
	// 						$error = $rules[$regex_key]($target_name, $value, $forms, $errors, $matches);
	// 						if(@strlen($error)) $errors[$target_name] = $error;
	// 						$forms[$target_name] = $value;
	// 					}
	// 				}
	// 			}
	// 		}
	// 	}
	// 	return $errors;
	// }

	/**
	 * 多次元配列変数を１次元キーにフラット化
	 */
	// public static function toFlattedArray($array, $prefix='') {
	// 	$result = [];
	// 	foreach ($array as $key => $value) {
	// 		$fullKey = $prefix==='' ? $key : $prefix.'['.$key.']';
	// 		if (is_array($value)) {
	// 			$result += self::toFlattedArray($value, $fullKey);
	// 		} else {
	// 			$result[$fullKey] = $value;
	// 		}
	// 	}
	// 	return $result;
	// }

	// /**
	//  * Get flatted forms
	//  * 
	//  * @return array $flatted_formdata フラット化済みのフォームデータを返す
	//  * ---
	//  * ex.
	//  * $_POST_FLAT = \VD::readFlatPost();
	//  */
	// public static function readFlatPost()
	// {
	// 	$rawInput = file_get_contents('php://input');
	// 	$flatted_formdata = [];
	// 	foreach (explode('&', $rawInput) as $pair) {
	// 		$keyValue = explode('=', $pair, 2);
	// 		if (count($keyValue) === 2) {
	// 			$key = urldecode($keyValue[0]);
	// 			$value = urldecode($keyValue[1]);
	// 			$flatted_formdata[$key] = $value;
	// 		}
	// 	}
	// 	error_log('!!!');
	// 	return $flatted_formdata;
	// }


	// キー文字列を使って、指定の変数構造から値へのリファレンスを返す
	// ex. $ref = get_reference_by_key_path($formdata,'words[1]['main']');
	public static function &get_reference_by_key_path(&$array, $key_path) {
		$keys = preg_split('/[\[\]]+/', $key_path, -1, PREG_SPLIT_NO_EMPTY);
		foreach ($keys as $key) {
			if (is_array($array) && array_key_exists($key, $array)) {
				$array = &$array[$key];
			} else {
				$null = null;
				return $null; // 参照が使えないのでnullを返す
			}
		}
		return $array;
	}

	/**
	 * HTML escape
	 * 
	 * @param string $string エスケープしたい文字列
	 * ---
	 * ex.
	 * <?= \VD::h($_POST_FLAT['onamae']) ?>
	 */
	public static function h(string|null $string)
	{
		return htmlspecialchars($string ?: '', ENT_QUOTES, 'UTF-8');
	}

	/**
	 * CSRFトークンを作成して出力
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token() ?>">
	 */
	public static function create_csrf_token(string $form_slug='form')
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
	 * if(\VD::check_csrf_token($_POST_FLAT['_csrf'], 'contact')) die('CSRF token is invalid');
	 */
	public static function check_csrf_token(string $csrf_token, string $form_slug='form')
	{
		return @$_SESSION['_csrf_token'][$form_slug]===$csrf_token;
	}

	/**
	 * hiddenを全て出力
	 * 
	 * @param array $form フォームデータ
	 * ---
	 * ex.
	 * <?= \VD::hiddens($_POST_FLAT) ?>
	 */
	public static function hiddens(array $form)
	{
		$hiddens = '';
		foreach($form as $key=>$value) {
			if(is_array($value)) {
				foreach($value as $k=>$v) {
					$hiddens .= '<input type="hidden" name="'.self::h($key).'['.self::h($k).']" value="'.self::h($v).'">'."\n";
				}
			} else {
				$hiddens .= '<input type="hidden" name="'.self::h($key).'" value="'.self::h($value).'">'."\n";
			}
			// $hiddens .= '<input type="hidden" name="'.self::h($key).'" value="'.self::h($value).'">'."\n";
		}
		return $hiddens;
	}

	/**
	 * checkedを出力
	 * 
	 * @param string 表示値
	 * @param string フォーム値
	 * ---
	 * ex.
	 * <input type="checkbox" name="hoge" value="1"<?= \VD::checked(1, $_POST_FLAT['hoge']) ?>>
	 */
	public static function checked(string|null $display_data, string|array|null $form_data)
	{
		if(is_array($form_data)) {
			return in_array($display_data, $form_data) ? ' checked' : '';
		} else {
			return $display_data===$form_data ? ' checked' : '';
		}
	}

	/**
	 * selectedを出力
	 * 
	 * @param string 表示値
	 * @param string フォーム値
	 * ---
	 * ex.
	 * <select name="hoge">
	 *   <option value="1"<?= \VD::selected(1, $_POST_FLAT['hoge']) ?>>1</option>
	 *   <option value="2"<?= \VD::selected(2, $_POST_FLAT['hoge']) ?>>2</option>
	 * </select>
	 */
	public static function selected(string $display_data, string $form_data)
	{
		return $display_data===$form_data ? ' selected' : '';
	}

	/**
	 * バリデーション：全角に変換する
	 */
	public static function to_zen(string $string)
	{
		return mb_convert_kana($string, 'ASKV');
	}

	/**
	 * バリデーション：全角ひらがなに変換する
	 */
	public static function to_kana(string $string)
	{
		return mb_convert_kana($string, 'ASHV');
	}

	/**
	 * バリデーション：全角カタカナに変換する
	 */
	public static function to_kata(string $string)
	{
		return mb_convert_kana($string, 'ASCKV');
	}

	/**
	 * バリデーション：全角英数字→半角英数字にする
	 */
	public static function to_han(string $string)
	{
		return mb_convert_kana($string, 'a');
	}

	/**
	 * バリデーション：正しい日付かチェック
	 * 
	 * @param string|int $date_or_year 日付文字列または年
	 * @param int $month 月
	 * @param int $day 日
	 * ---
	 * ex.
	 * <?= \VD::is_date('2025-1-2') ?'OK':'NG'?>
	 * <?= \VD::is_date('2025/1/2') ?'OK':'NG'?>
	 * <?= \VD::is_date('2025年1月2日') ?'OK':'NG'?>
	 * <?= \VD::is_date('2025年2月28日') ?'OK':'NG'?>
	 */
	public static function is_date(string|int $date_or_year, int $month=null, int $day=null)
	{
		if($month && $day) {
			return checkdate($month, $day, $date_or_year);
		} else {
			if(preg_match('/^(\d{4})\D+(\d{1,2})\D+(\d{1,2})\D*$/', $date_or_year, $matches)) {
				return checkdate($matches[2], $matches[3], $matches[1]);
			} else {
				return false;
			}
		}
	}

	/**
	 * バリデーション：正しい時間かチェック
	 * 
	 * @param string|int $hour_or_year 時間文字列または時
	 * @param int $minute 分
	 * @param int $sec 秒
	 * ---
	 * ex.
	 * <?= \VD::is_time('23:59:59') ?'OK':'NG'?>
	 * <?= \VD::is_time(23,59,59) ?'OK':'NG'?>
	 * <?= \VD::is_time('23時59分60秒') ?'OK':'NG'?>
	 */
	public static function is_time(string|int $hour_or_year, int $minute=null, int $sec=null)
	{
		if($minute && $sec) {
			return $hour_or_year>=0 && $hour_or_year<=23 && $minute>=0 && $minute<=59 && $sec>=0 && $sec<=59;
		} else {
			if(preg_match('/^(\d{1,2})\D+(\d{1,2})\D+(\d{1,2})\D*$/', $hour_or_year, $matches)) {
				return $matches[1]>=0 && $matches[1]<=23 && $matches[2]>=0 && $matches[2]<=59 && $matches[3]>=0 && $matches[3]<=59;
			} else {
				return false;
			}
		}
	}

	/**
	 * バリデーション：正しいURLかチェック
	 * 
	 * @param string $url URL文字列
	 * ---
	 * ex.
	 * <?= \VD::is_url('https://example.com') ?'OK':'NG'?>
	 */
	public static function is_url(string $url, $domain_check=false)
	{
		$result = filter_var($url, FILTER_VALIDATE_URL);
		if(!$result) return false;
		// ドメインチェック
		if($domain_check){
			$domain = parse_url($url, PHP_URL_HOST);
			$result =
				checkdnsrr($domain, 'MX') ||
				checkdnsrr($domain, 'A') ||
				checkdnsrr($domain, 'AAAA')
			;
		}
		return $result;
	}

	/**
	 * バリデーション：正しいメールアドレスかチェック
	 */
	public static function is_email(string $email, $domain_check=false)
	{
		$result = filter_var($email, FILTER_VALIDATE_EMAIL);
		if(!$result) return false;
		// ドメインチェック
		if($domain_check){
			$domain = substr($email, strpos($email, '@') + 1);
			$result =
				checkdnsrr($domain, 'MX') ||
				checkdnsrr($domain, 'A') ||
				checkdnsrr($domain, 'AAAA')
			;
		}
		return $result;
	}
}

/**
 * Show flated forms & h()
 * 
 * like echo \VD::h(@$_POST_FLAT[$name]);
 * ---
 * ex.
 * <input value="<?= VD('onamae') ?>">
 */
function VD($name) {
	global $_POST_FLAT;
	return \VD::h(@$_POST_FLAT[$name]);
}
