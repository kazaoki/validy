<?php

@session_start(); // for CSRF token

/**
 * JSからのバリデーション開始
 */
// require や include されてきた場合
if (debug_backtrace()) {

	// POST通信ならフラットデータを生成しておく
	if ('POST' === @$_SERVER['REQUEST_METHOD']) {
		$formdata = [];
		$rawdata = [];
		\VD::create_relayed_data_pair(http_build_query($_POST), $formdata, $rawdata);
	}
}

// JSからfetchされてきた場合
else {

	// JSからAjaxとしてのPOSTリクエストでなければ 400 エラーで終了
	if ('ajax-validate' !== @$_POST['mode']) {
		header('Content-Type: application/json');
		http_response_code(400);
		echo json_encode(['status' => 'error']);
		exit;
	}

	// error_log(print_r($_POST,1));

	$_VD = [];
	try {

		// URLに rules クエリがなかったらNG。
		if (@strlen(@$_GET['rules'])) {
			$_VD['rule_file'] = @$_GET['rules'];
		} else {
			throw new \Exception('rules not defined.');
		}

		// rules クエリ がファイル名として危険な文字が使われてたらNG
		if (preg_match('/[^a-zA-Z0-9_\-]/', $_VD['rule_file'])) {
			throw new \Exception('rules contains invalid characters.');
		}

		// ルールファイル読み込みに失敗したらNG
		if (!isset($multiples)) $multiples = [];
		if (!isset($rules)) $rules = [];
		$rules_filepath = __DIR__ . '/rules/' . $_VD['rule_file'] . '.php';
		if (!file_exists($rules_filepath)) throw new \Exception('rules not found.');
		include_once $rules_filepath;

		// 受信データのデコード/パース/整理
		$formdata = [];
		$rawdata = [];
		\VD::create_relayed_data_pair(@$_POST['encoded_formdata'], $formdata, $rawdata);
		$original_rawdata = unserialize(serialize($rawdata));

		// 追加情報JSONを戻す
		if (isset($formdata['_vd_groups'])) $_VD['groups'] = json_decode($formdata['_vd_groups'], true);
		if (isset($formdata['_vd_options'])) $_VD['options'] = json_decode($formdata['_vd_options'], true);

		// 値の前後トリム除去（全角などの空白文字も対象）
		array_walk_recursive($formdata, function (&$item) {
			$item = preg_replace('/^\s+|\s+$/u', '', $item);
		});

		// バリデーション実行
		$vd = new \VD($formdata, $rawdata, $rules, $multiples, ['groups' => @$_VD['groups'], 'options' => @$_VD['options']]);
		$vd->doValidation();
		$_VD['rawdata'] = $vd->getRawdata();
		$_VD['errors'] = $vd->getErorrs();

		// 差分情報を見つける
		$_VD['changed'] = [];
		foreach ($_VD['rawdata'] as $key => $value) {
			if (!array_key_exists($key, $original_rawdata) || $original_rawdata[$key] !== $value) {
				$_VD['changed'][] = $key;
			}
		}
	} catch (\Exception $e) {
		$_VD['fatal'] = 'Validy PHP fatal error: ' . $e->getMessage();
	}

	// JS側にJSONで結果を返す
	header('Content-Type: application/json');
	echo json_encode($_VD);
	exit;
}

/**
 * その他、静的メソッドの定義
 */
class VD
{
	private $formdata  = [];
	private $rawdata   = [];
	private $rules     = [];
	private $multiples = [];
	private $groups    = [];
	private $options   = [];
	private $errors    = [];

	// コンストラクタ
	public function __construct(array $formdata, array $rawdata, array $rules, array $multiples, array $options = null)
	{
		$this->formdata  = $formdata;
		$this->rawdata   = $rawdata;
		$this->rules     = $rules;
		$this->multiples = $multiples;
		$this->groups    = $options['groups'];
		$this->options   = $options['options'];
		$this->errors    = [];
	}

	// Getter
	public function getFormdata() { return $this->formdata; }
	public function getRawdata()  { return $this->rawdata; }
	public function getErorrs()   { return $this->errors; }

	// バリデーション実行
	public function doValidation()
	{
		// ブラケットなしグループ名のみ抽出しておく
		$group_names = array_unique(array_map(function ($key) {
			return self::remove_brackets($key);
		}, array_keys($this->groups)));

		// ルール定義を回す
		foreach ($this->rules as $rulekey => $func) {
			$done = false;

			if (in_array($rulekey, $group_names)) {
				// グループ要素でバリデーション
				foreach ($this->groups as $group_name => $element_names) {
					if ($rulekey === self::remove_brackets($group_name)) {
						$values = [];
						$names = [];
						foreach ($element_names as $element_name) {
							$values[\VD::remove_brackets($element_name)] = &$this->rawdata[$element_name];
							$names[] = $element_name;
						}
						$error = $func($values, [$group_name => $names], $this->formdata, $this->errors, $this->options);
						if (strlen($error ?: '')) $this->errors[$group_name] = $error;
						$done = true;
					}
				}
			} else {
				// グループでない要素でバリデーション
				foreach ($this->rawdata as $name => &$value) {
					if (in_array($name, array_keys($this->groups))) continue; // groups で指定されている要素は除外するようにする（重複回避
					if ($rulekey === self::remove_brackets($name)) {
						$error = $func($value, $name, $this->formdata, $this->errors, $this->options);
						if (strlen($error ?: '')) $this->errors[$name] = $error;
						$done = true;
					}
				}
			}

			// ここまできてバリデーションが実行されていないのは、チェック等の要素が未選択状態かカスタム要素なので、空要素でバリデーションする
			if (!$done) {
				$this->formdata[$rulekey] = [];
				$this->rawdata[$rulekey] = &$this->formdata[$rulekey];
				$error = $func($this->rawdata[$rulekey], $rulekey, $this->formdata, $this->errors, $this->options);
				if (strlen($error ?: '')) $this->errors[$rulekey] = $error;
			}
		}
	}

	// フォームデータの連結文字列を元に、リレーされたフォームデータ２種データを生成する（構造化版=$formdata、フラット版=$rawdata）
	public static function create_relayed_data_pair($base_str, &$formdata, &$rawdata)
	{
		$formdata = [];
		$rawdata = [];
		foreach (explode('&', $base_str) as $pair) {
			$parts = explode('=', $pair, 2);
			$key = urldecode($parts[0]);
			$value = isset($parts[1]) ? urldecode($parts[1]) : null;
			parse_str($pair, $_data);
			$formdata = array_merge_recursive($formdata, $_data);
			$rawdata[$key] = &self::get_reference_by_key_path($formdata, $key); // これで、$formdata と $rawdata はキーは違えど同じ値へのリファレンスを共有してることになる。
		}
	}

	// キー文字列を使って、指定の変数構造から値へのリファレンスを返す
	// ex. $ref = get_reference_by_key_path($formdata,'words[1]['main']');
	public static function &get_reference_by_key_path(&$array, $key_path)
	{
		$keys = preg_split('/[\[\]]+/', $key_path, -1, PREG_SPLIT_NO_EMPTY);
		foreach ($keys as $key) {
			if (is_array($array) && array_key_exists($key, $array)) {
				$array = &$array[$key];
			} else {
				$null = null;
				return $null;
			}
		}
		return $array;
	}

	// 添字カッコ以降を除去する
	public static function remove_brackets($key)
	{
		return preg_replace('/\[.*$/', '', $key);
	}

	// $_POST値からバリデーションを実行する（確認画面や送信直前チェック時など）
	public static function ValidationFromPost()
	{
		global $formdata;
		global $rawdata;
		global $rules;
		global $multiples;
		$vd = new self($formdata, $rawdata, $rules, $multiples, json_decode($formdata['_vd_groups'], true));
		$vd->doValidation();
		return $vd->getErorrs();
	}


	/**
	 * CSRFトークンを作成して出力
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * <input type="hidden" name="_csrf" value="<?= \VD::gen_csrf_token('contact') ?>">
	 */
	public static function create_csrf_token(string $form_slug = 'form')
	{
		if (@$_SESSION['_csrf_token'][$form_slug]) return $_SESSION['_csrf_token'][$form_slug];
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
	public static function check_csrf_token(string $csrf_token, string $form_slug = 'form')
	{
		return @$_SESSION['_csrf_token'][$form_slug] === $csrf_token;
	}

	/**
	 * CSRFトークンをクリア
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * \VD::clear_csrf_token('contact');
	 */
	public static function clear_csrf_token(string $form_slug = 'form')
	{
		$k = $_SESSION['_csrf_token'][$form_slug];
		unset($_SESSION['_csrf_token'][$form_slug]);
		return $k;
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
	public static function is_date(string|int $date_or_year, int $month = null, int $day = null)
	{
		if ($month && $day) {
			return checkdate($month, $day, $date_or_year);
		} else {
			if (preg_match('/^(\d{4})\D+(\d{1,2})\D+(\d{1,2})\D*$/', $date_or_year, $matches)) {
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
	public static function is_time(string|int $hour_or_year, int $minute = null, int $sec = null)
	{
		if ($minute && $sec) {
			return $hour_or_year >= 0 && $hour_or_year <= 23 && $minute >= 0 && $minute <= 59 && $sec >= 0 && $sec <= 59;
		} else {
			if (preg_match('/^(\d{1,2})\D+(\d{1,2})\D+(\d{1,2})\D*$/', $hour_or_year, $matches)) {
				return $matches[1] >= 0 && $matches[1] <= 23 && $matches[2] >= 0 && $matches[2] <= 59 && $matches[3] >= 0 && $matches[3] <= 59;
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
	public static function is_url(string $url, $domain_check = false)
	{
		$result = filter_var($url, FILTER_VALIDATE_URL);
		if (!$result) return false;
		// ドメインチェック
		if ($domain_check) {
			$domain = parse_url($url, PHP_URL_HOST);
			$result =
				checkdnsrr($domain, 'MX') ||
				checkdnsrr($domain, 'A') ||
				checkdnsrr($domain, 'AAAA');
		}
		return $result;
	}

	/**
	 * バリデーション：正しいメールアドレスかチェック
	 */
	public static function is_email(string $email, $domain_check = false)
	{
		$result = filter_var($email, FILTER_VALIDATE_EMAIL);
		if (!$result) return false;
		// ドメインチェック
		if ($domain_check) {
			$domain = substr($email, strpos($email, '@') + 1);
			$result =
				checkdnsrr($domain, 'MX') ||
				checkdnsrr($domain, 'A') ||
				checkdnsrr($domain, 'AAAA');
		}
		return $result;
	}

	/**
	 * HTML escape
	 * 
	 * @param string $string エスケープしたい文字列
	 * ---
	 * ex.
	 * <?= \VD::h(@$_POST['onamae']) ?>
	 * またはエイリアス__H()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <?= __H(@$_POST['onamae']) ?>
	 */
	public static function h(string|null $string)
	{
		return htmlspecialchars($string ?: '', ENT_QUOTES, 'UTF-8');
	}

	/**
	 * hiddenを全て出力
	 * 
	 * @param array $form フォームデータ
	 * ---
	 * ex.
	 * <?= \VD::hiddens($_POST) ?>
	 * またはエイリアス__HIDDENS()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <?= __HIDDENS($_POST) ?>
	 */
	public static function hiddens(array $form)
	{
		$hiddens = '';
		foreach ($form as $key => $value) {
			if (is_array($value)) {
				foreach ($value as $k => $v) {
					$hiddens .= '<input type="hidden" name="' . self::h($key) . '[' . self::h($k) . ']" value="' . self::h($v) . '">' . "\n";
				}
			} else {
				$hiddens .= '<input type="hidden" name="' . self::h($key) . '" value="' . self::h($value) . '">' . "\n";
			}
			// $hiddens .= '<input type="hidden" name="'.self::h($key).'" value="'.self::h($value).'">'."\n";
		}
		return $hiddens;
	}

	/**
	 * 指定キーのフォーム値をエスケープして出力
	 * 
	 * @param string $name フォーム要素名
	 * ---
	 * ex.
	 * <?= \VD::valued('onamae')) ?>
	 * またはエイリアス__VALUED()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <?= __VALUED('onamae') ?>
	 */
	public static function valued(string $name)
	{
		global $rawdata;
		return \VD::h(@$rawdata[$name]);
	}

	/**
	 * 条件が合えば ' checked' を出力
	 * 
	 * @param string 要素名
	 * @param string 対象値
	 * ---
	 * ex.
	 * <input type="checkbox" name="hoge" value="1"<?= \VD::checked('gender', '女性') ?>>
	 * <input type="checkbox" name="hoge" value="1"<?= \VD::checked('女性'===@$_POST['gender']) ?>> または第一数引数のみなら真偽で判定
	 * またはエイリアス__CHECKED()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <input type="checkbox" name="hoge" value="1"<?= __CHECKED('gender', '女性') ?>>
	 * <input type="checkbox" name="hoge" value="1"<?= __CHECKED('女性'===@$_POST['gender']) ?>> または第一数引数のみなら真偽で判定
	 */
	public static function checked($name, string|null $value=null)
	{
		global $formdata;
		global $rawdata;
		$data = isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name];
		if(1===func_num_args()) return !!$name ? ' checked' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' checked' : '';
		} else {
			return $data===$value ? ' checked' : '';
		}
	}

	/**
	 * 条件が合えば ' selected' を出力
	 * 
	 * @param string 要素名
	 * @param string 対象値
	 * ---
	 * ex.
	 * <option value="1"<?= \VD::selected('hoge', 1)>>1</option>
	 * <option value="1"<?= \VD::selected(1===(int)@$_POST['hoge'])>>1</option> または第一数引数のみなら真偽で判定
	 * またはエイリアス__SELECTED()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <option value="1"<?= __SELECTED('hoge', 1)>>1</option>
	 * <option value="1"<?= __SELECTED(1===(int)@$_POST['hoge'])>>1</option> または第一数引数のみなら真偽で判定
	 */
	public static function SELECTED(string $name, string $value)
	{
		global $formdata;
		global $rawdata;
		$data = isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name];
		if(1===func_num_args()) return !!$name ? ' selected' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' selected' : '';
		} else {
			return $data===$value ? ' selected' : '';
		}
	}
}

/**
 * エイリアス関数定義
 * ---
 * __H() -> \VD::h()
 * __HIDDENS() -> \VD::hiddens()
 * __VALUED() -> \VD::valued()
 * __CHECKED() -> \VD::checked()
 * __SELECTED() -> \VD::selected()
 */
if(!function_exists('__H'))        { function __H(string|null $string) { return \VD::h($string); } };
if(!function_exists('__HIDDENS'))  { function __HIDDENS(array $form) { return \VD::hiddens($form); } };
if(!function_exists('__VALUED'))   { function __VALUED(string $name) { return \VD::valued($name); } };
if(!function_exists('__CHECKED'))  { function __CHECKED($name, string|null $value=null) { return \VD::checked($name, $value); } };
if(!function_exists('__SELECTED')) { function __SELECTED($name, string $value) { return \VD::selected($name, $value); } };
