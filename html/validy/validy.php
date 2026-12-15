<?php

// 定数宣言
define('VALIDY_PHP_VERSION', '1.0.19');
if(!defined('__N')) define('__N', "\n");

// セッション開始 for CSRF token
if(PHP_SESSION_NONE===session_status()) session_start();

// WordPressテンプレートから実行する場合、POSTデータのスラッシュを除去
if(function_exists('wp_unslash') && 'POST'===$_SERVER['REQUEST_METHOD']) {
	/** @disregard */
	$_POST = wp_unslash($_POST);
}

/**
 * JSからのバリデーション開始
 */
// require や include されてきた場合
if (debug_backtrace()) {
	\VD::update($_POST); // $_POSTが書き換わった際に手動で再度呼び出してもOK
}

// JSからfetchされてきた場合
else {

	// JSからAjaxとしてのPOSTリクエストでなければ 400 エラーで終了
	if ('ajax-validate'!==@$_POST['mode']) {
		header('Content-Type: application/json');
		http_response_code(400);
		echo json_encode(['status' => 'error']);
		exit;
	}

	// POSTリクエストのサイズをチェック
	$postMaxSize = ini_get('post_max_size');
	if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > \VD::convert_to_bytes($postMaxSize)) {
		header('Content-Type: application/json');
		http_response_code(400);
		echo json_encode([
			'status' => 'error',
			'message' => "エラー: POSTデータのサイズが制限（{$postMaxSize}）を超えています。",
		]);
		exit;
	}

	$_VD = [];
	try {

		global $VD_FORMDATA;
		global $VD_RAWDATA;
		global $VD_RULES;

		// URLに rules クエリがなかったらNG。
		$rules_query = @$_GET['rules'] ?: @$_GET['rule'];
		if (@strlen($rules_query)) {
			$_VD['rule_file'] = trim($rules_query, '/'); // 先頭スラッシュと末尾スラッシュは除去
		} else {
			throw new \Exception('rules not defined.');
		}

		// rules クエリ がファイル名として危険な文字が使われてたらNG
		if (preg_match('/[^a-zA-Z0-9_\-\/]/', $_VD['rule_file'])) {
			throw new \Exception('rules contains invalid characters.');
		}

		// ルールファイル読み込みに失敗したらNG
		if (!isset($VD_RULES)) $VD_RULES = [];
		$rules_filepath = __DIR__ . '/rules/' . $_VD['rule_file'] . '.php';
		if (!file_exists($rules_filepath)) throw new \Exception('rules `'.$_VD['rule_file'].'` not found.');
		include_once $rules_filepath;

		// 受信データのデコード
		$encoded_formdata = $_POST['encoded_formdata'] ?? '';
		parse_str(is_string($encoded_formdata) ? $encoded_formdata : '', $VD_FORMDATA);
		$vd_adds = $VD_FORMDATA['_vd_adds'] ?? null;
		$_VD['adds'] = is_string($vd_adds) ? json_decode($vd_adds, true) : null;
		if (!is_array($_VD['adds'])) $_VD['adds'] = null;
		unset($VD_FORMDATA['_vd_adds']);

		// $VD_FORMDATA$rawdataとのリファレンス連結
		if (!is_array($VD_FORMDATA)) $VD_FORMDATA = [];
		$VD_RAWDATA = [];
		\VD::flatten_with_reference($VD_FORMDATA, $VD_RAWDATA);
		$original_rawdata = unserialize(serialize($VD_RAWDATA));

		// ファイルアップロードの場合はここでPHPシステム設定のファイル制限のチェックを行う
		$upload_max_filesize = \VD::convert_to_bytes(ini_get('upload_max_filesize'));
		$post_max_size = \VD::convert_to_bytes(ini_get('post_max_size'));
		$toal_size = 0;
		if(!empty($_VD['adds']['files']) && is_array($_VD['adds']['files'])) {
			foreach ($_VD['adds']['files'] as $name=>$data) {
				if(!isset($data['files']) || !is_array($data['files'])) continue;
				foreach($data['files'] as $info) {
					if(!isset($info['size']) || !is_numeric($info['size']) || $info['size'] < 0) continue;
					// 個々のファイルサイズについて
					if($info['size'] > $upload_max_filesize) {
						$_VD['errors'][$name] = 'ファイルサイズがサーバの設定を超えています。（１ファイルにつき ' . ini_get('upload_max_filesize') . 'B まで）';
					}
					$toal_size += $info['size'];
					// 合計ファイルサイズについて
					if($toal_size > $post_max_size) {
						$_VD['errors'][$name] = 'ファイルサイズ合計がサーバの設定を超えています。（ファイル合計 ' . ini_get('post_max_size') . 'B まで）';
					}
				}
			}
		}
		// バリデート実行
		$vd = new \VD($VD_FORMDATA, $VD_RAWDATA, $VD_RULES, $_VD['adds']);
		$vd->do_validate();
		$_VD['rawdata'] = $vd->rawdata;
		$_VD['formdata_json'] = json_encode($vd->formdata);
		$_VD['errors'] = array_merge((array)@$_VD['errors'], (array)$vd->errors);

		// 差分情報を見つける
		$_VD['changed'] = [];
		foreach ((array)$original_rawdata as $key=>$value) {
			if(isset($_VD['adds']['files'][\VD::remove_brackets($key)])) continue; // file要素は除外
			if($value!==@$_VD['rawdata'][$key]) {
				$_VD['changed'][] = isset($VD_RULES[\VD::remove_brackets($key).'[]'])
					? preg_replace('/\[[^\[\]]+\]$/', '', $key)
					: $key
				;
			}
		}
		foreach ((array)$_VD['rawdata'] as $key=>$value) {
			if(isset($_VD['adds']['files'][\VD::remove_brackets($key)])) continue; // file要素は除外
			if(!array_key_exists($key, $original_rawdata) && \VD::is_empty($value)) continue;
			if(!array_key_exists($key, $original_rawdata) || $original_rawdata[$key]!==$value) {
				$_VD['changed'][] = isset($VD_RULES[\VD::remove_brackets($key).'[]'])
					? preg_replace('/\[[^\[\]]+\]$/', '', $key)
					: $key
				;
			}
		}
		$_VD['changed'] = array_unique($_VD['changed']);
	} catch (\Exception $e) {
		$_VD['fatal'] = 'Validy PHP fatal error: ' . $e->getMessage();
	}

	// sleep(1); error_log('3');
	// sleep(1); error_log('2');
	// sleep(1); error_log('1');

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
	public $formdata       = [];
	public $rawdata        = [];
	public $rules          = [];
	public $groups         = [];
	public $files          = [];
	public $errors         = [];

	// コンストラクタ
	// public function __construct(array $formdata, array $rawdata, array $rules, array|null $adds)
	public function __construct(array $formdata, array $rawdata, array $rules, $adds)
	{
		$this->formdata       = $formdata;
		$this->rawdata        = $rawdata;
		$this->rules          = $rules;
		$this->groups         = @$adds['groups'] ?: [];
		$this->files          = @$adds['files'] ?: [];
		$this->errors         = [];
	}

	// 初期化
	public static function update($set_post=null)
	{
		global $VD_FORMDATA;
		global $VD_RAWDATA;

		// $_POSTが入っていればフォームデータを生成しておく
		if(isset($_POST)) {
			$VD_FORMDATA = $set_post ?: $_POST;
			\VD::flatten_with_reference($VD_FORMDATA, $VD_RAWDATA);
			// $VD_FORMDATA=階層版、$VD_RAWDATA=フラット版 ※それぞれのデータは同じ値へのリファレンスを持つ
		}

		// 値の正規化（空白トリム、改行コードの統一等）
		$VD_FORMDATA = (array)$VD_FORMDATA;
		array_walk_recursive($VD_FORMDATA, function(&$item) {
			$item = \VD::normalize($item);
		});

		// POSTリクエストのサイズをチェック
		$postMaxSize = ini_get('post_max_size');
		if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > \VD::convert_to_bytes($postMaxSize)) {
			die("エラー: POSTデータのサイズが制限（{$postMaxSize}）を超えています。");
		}
	}

	// バリデート実行
	public function do_validate()
	{
		// 追加情報まとめ
		$adds = [
			'groups'         => &$this->groups,
			'files'          => &$this->files,
		];

		// 値の正規化（空白トリム、改行コードの統一等）
		array_walk_recursive($this->formdata, function (&$item) {
			$item = \VD::normalize($item);
		});

		// ルール定義を回す
		foreach ($this->rules as $rulekey=>$func) {
			$is_processed = false;

			// ルールキーの末尾が`[]`なら配列として扱う
			$array_values_mode = !!preg_match('/\[\]$/', $rulekey);
			if($array_values_mode) $rulekey = preg_replace('/\[\]$/', '', $rulekey);

			// $valueをセットする際に調整する関数（ファイル等であればそのデータをセットする）
			$adujst_func = function(&$value, $keys, &$formdata, &$errors, &$adds) use($rulekey, $func, $array_values_mode) {
				// ファイル要素の場合、data-vd-filedata にセットされた情報をもとに $value にセットする
				$target_key = is_array($keys)
					? self::keys_to_string($keys)
					: $rulekey
				;
				if(isset($adds['files'][$target_key])) {
					$value = $array_values_mode
						? @$adds['files'][$target_key]['files']
						: @$adds['files'][$target_key]['files'][0]
					;
				}
				// ルール定義実行
				return $func($value, $keys, $formdata, $errors, $adds);
			};

			// グループ単位の処理
			{
				// グループを回す
				$values = [];
				foreach ($this->groups as $group_name=>$element_names) {
					// 値用意
					$_value = [];
					foreach ($element_names as $element_name) {
						$_value[$element_name] = &$this->rawdata[$element_name];
					}
					// ルールキーとブラケット無しのグループ名がマッチしたら処理
					if($rulekey===self::remove_brackets($group_name)) {
						// 配列要素ならデータをまとめていく
						if($array_values_mode) {
							$values[$group_name][] = $_value;
						}
						// 配列要素でなければ個々にバリデーション実行
						else {
							$error = $adujst_func(
								$_value,
								preg_split("/\[(.*?)\]/", $group_name, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY),
								$this->formdata,
								$this->errors,
								$adds
							);
							if(!self::is_empty($error)) $this->errors[$group_name] = $error;
							$is_processed = true;
						}
					}
				}
				// まとめたデータがあればバリデーション実行
				foreach($values as $group_name=>&$values) {
					if($count=count($values)){
						if(1===$count) $values = $values[0]; // 1つなら配列にしない
						$error = $adujst_func(
							$values,
							preg_split("/\[(.*?)\]/", $group_name, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY),
							$this->formdata,
							$this->errors,
							$adds
						);
						if(!self::is_empty($error)) $this->errors[$group_name] = $error;
						$is_processed = true;
					}
				}
			}

			if($is_processed) continue; // ここまでで処理済みなら次のルールへ

			// 要素単位の処理（非グループ）
			{
				// 配列要素なら同名要素まとめてバリデーション実行
				if($array_values_mode) {
					$error = $adujst_func(
						$this->formdata[$rulekey],
						$rulekey,
						$this->formdata,
						$this->errors,
						$adds
					);
					if(!self::is_empty($error)) $this->errors[$rulekey] = $error;
					$is_processed = true;
				}
				// 配列要素モードでなければ要素ごとにバリデーション実行
				else {
					foreach ($this->rawdata as $name=>&$value) {
						if($rulekey===self::remove_brackets($name)) {
							$error = $adujst_func(
								$value,
								preg_split("/\[(.*?)\]/", $name, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY),
								$this->formdata,
								$this->errors,
								$adds
							);
							if(!self::is_empty($error)) $this->errors[$name] = $error;
							$is_processed = true;
						}
					}
				}
			}

			if($is_processed) continue; // ここまでで処理済みなら次のルールへ

			// ここまできても特に対象のデータが無いようならそのままバリデーション実行（カスタムルール）
			{
				$temp = null;
				$error = $adujst_func(
					$temp,
					[$rulekey],
					$this->formdata,
					$this->errors,
					$adds
				);
				if(!self::is_empty($error)) $this->errors[$rulekey] = $error;
			}
		}

		// フォームデータの再バインド
		$this->rawdata = [];
		\VD::flatten_with_reference($this->formdata, $this->rawdata);

	}

	public static function flatten_with_reference(&$source, &$result, $prefix='') {
		if(!$source) return;
		foreach ($source as $key=>&$value) {
			$fullKey = $prefix==='' ? $key : "{$prefix}[$key]";
			if (is_array($value)) {
				self::flatten_with_reference($value, $result, $fullKey);
			} else {
				$result[$fullKey] = &$value;
			}
		}
	}

	// 添字カッコ以降を除去する
	public static function remove_brackets($key)
	{
		return preg_replace('/\[.*$/', '', $key);
	}

	// 現在のフォームデータを元にバリデートを実行する（確認画面や送信直前チェック時など）
	public static function validation()
	{
		$_vd_adds = @$_POST['_vd_adds'] ? json_decode(stripslashes(trim($_POST['_vd_adds'], '"')), true) : null;
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		global $VD_RULES;
		$vd = new self(
			$VD_FORMDATA,
			$VD_RAWDATA,
			$VD_RULES,
			$_vd_adds
		);
		$vd->do_validate();
		$_POST = array_merge($_POST, $VD_RAWDATA);
		return $vd->errors;
	}

	// CSRFトークン値を生成 →__CSRF_GEN()
	public static function csrf_generate($form_slug='vd-form')
	{
		if (@$_SESSION['_csrf_token'][$form_slug]) return $_SESSION['_csrf_token'][$form_slug];
		$csrf_token = bin2hex(random_bytes(32));
		$_SESSION['_csrf_token'][$form_slug] = $csrf_token;
		return $csrf_token;
	}

	// CSRFトークン値を認証 →__CSRF_AUTH()
	public static function csrf_auth($csrf_token, $form_slug='vd-form')
	{
		return strlen((string)$csrf_token) && @$_SESSION['_csrf_token'][$form_slug] === $csrf_token;
	}

	// CSRFトークン値をクリア →__CSRF_CLEAR()
	public static function csrf_clear($form_slug='vd-form')
	{
		$k = $_SESSION['_csrf_token'][$form_slug];
		unset($_SESSION['_csrf_token'][$form_slug]);
		return $k;
	}

	// 文字列のエスケープ → __H()
	public static function h($string)
	{
		return htmlspecialchars((string)$string ?: '', ENT_QUOTES, 'UTF-8');
	}

	// 文字個数を返す → __LENGTH()
	public static function length($name, $charset='UTF-8')
	{
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($VD_RAWDATA[$name]) ? $VD_RAWDATA[$name] : @$VD_FORMDATA[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(is_null($data)) return 0;
		if(is_scalar($data)) return mb_strlen((string)$data, $charset);
		if(is_array($data)) {
			$length = 0;
			foreach ($data as $value) {
				$length += self::length($value, $charset);
			}
			return $length;
		}
		return 0;
	}

	// hiddenを吐き出す → __HIDDNES()
	public static function hiddens($data=null, $prefix='')
	{
		// フォームデータ更新
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		\VD::flatten_with_reference($VD_FORMDATA, $VD_RAWDATA);
		// 再帰しながらデータ展開
		if(!isset($data)) $data = $VD_RAWDATA;
		$html = '';
		$_recursive = function($data, $prefix) use(&$html, &$_recursive) {
			if(!$data) return;
			foreach ($data as $key => $value) {
				// 数値インデックスなら [] を使う
				$isNumeric = is_int($key);
				$name = $prefix
					? ($isNumeric ? "{$prefix}[]" : "{$prefix}[{$key}]")
					: $key;
				if (is_array($value)) {
					$_recursive($value, $name);
				} else {
					$html .= sprintf(
						'<input type="hidden" name="%s" value="%s">' . "\n",
						htmlspecialchars((string)$name, ENT_QUOTES, 'UTF-8'),
						htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')
					);
				}
			}
		};
		$_recursive($data, $prefix);
		return $html;
	}

	// 値を出力する → __VALUED()
	public static function valued($name, $glue=null, $cap=null, $escape=true)
	{
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($VD_RAWDATA[$name]) ? $VD_RAWDATA[$name] : @$VD_FORMDATA[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(self::is_empty($data)) return '';
		// 配列データの場合
		if(is_array($data)) {
			// もし引数が１つなら各値をh()したデータを返す（多階層対応）
			if(1===func_num_args() || null===$glue) {
				array_walk_recursive($data, function(&$v) use($escape) {
					$v = $escape ? self::h($v) : $v;
				});
				return $data;
			}
			// もし引数が２つ以上なら各値をh()した上で連結した文字列を返す（多階層はフラット化して連結）
			else {
				$list = [];
				array_walk_recursive($data, function($v) use(&$list) {
					$list[] = $v;
				});
				return implode($glue, array_map(function($v) use($cap, $escape) { return ($cap?:'').($escape ? self::h($v) : $v); }, $list));
			}
		}
		// スカラデータの場合
		else {
			return $escape
				? ($cap?:'').self::h($data).($glue?:'') // スカラデータで第二第三引数がある場合は、値があればそれを連結するという挙動に（入っていれば'~様'つける、ような用途）
				: ($cap?:'').$data.($glue?:'')
			;
		}
	}

	// 値(生)を出力する → __VALUED_RAW()
	public static function valued_raw($name, $glue=null, $cap=null)
	{
		return self::valued($name, $glue, $cap, false);
	}

	// 有効なら` checked`を出力する → __CHECKED()
	public static function checked($name, $value=null)
	{
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($VD_RAWDATA[$name]) ? $VD_RAWDATA[$name] : @$VD_FORMDATA[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(1===func_num_args()) return $data ? ' checked' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' checked' : '';
		} else {
			return (string)$data===(string)$value ? ' checked' : '';
		}
	}

	// 有効なら` selected`を出力する → __SELECTED()
	public static function selected($name, $value)
	{
		global $VD_FORMDATA;
		global $VD_RAWDATA;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($VD_RAWDATA[$name]) ? $VD_RAWDATA[$name] : @$VD_FORMDATA[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(1===func_num_args()) return !!$name ? ' selected' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' selected' : '';
		} else {
			return (string)$data===(string)$value ? ' selected' : '';
		}
	}

	// 全角に変換
	public static function to_zen($value) {
		return self::mb_convert_kana_deep($value, 'ASKV');
	}

	// 半角に変換
	public static function to_han($value) {
		return self::mb_convert_kana_deep($value, 'ask');
	}

	// 全角ひらがなに変換
	public static function to_hira($value) {
		return self::mb_convert_kana_deep($value, 'HVc');
	}

	// 全角カタカナに変換
	public static function to_kata($value) {
		return self::mb_convert_kana_deep($value, 'KVC');
	}

	// 半角数字に変換
	public static function to_num($value) {
		return self::mb_convert_kana_deep($value, 'rnas');
	}

	// 値は空か（配列の場合、全て空の場合にのみ true を返す）
	public static function is_empty($value) {
		if(is_array($value)||is_object($value)) {
			$found = false;
			array_walk_recursive(
				$value,
				function($v) use(&$found) {
					if($found) return;
					if(!self::is_empty($v)) $found = true;
				}
			);
			return !$found;
		} else {
			// スカラの場合
			return null===$value || ''===$value || 0===$value || 0===strlen(trim((string)$value));
		}
	}

	// 配列の値に空が含まれるか（全体を見て１つでも空要素があるならtrueを返す）
	public static function has_empty($value) {
		if(is_array($value)||is_object($value)) {
			$empty = false;
			array_walk_recursive(
				$value,
				function($v) use(&$empty) {
					if($empty) return;
					if(self::is_empty($v)) $empty = true;
				}
			);
			return $empty;
		} else {
			// スカラの場合
			return self::is_empty($value);
		}
	}

	// 数値か
	public static function is_num($value) {
		return !!preg_match('/^-?\d+(\.\d+)?$/', $value);
	}

	// 電話番号っぽいか
	public static function is_tel($value) {
		return
			!!preg_match('/^\+?\d{1,4}[-\s]?\(?\d{2,4}\)?[-\s]?\d{2,4}[-\s]?\d{3,4}$/', $value)
			&&
			strlen(preg_replace('/[-\s\(\)]/', '', $value)) >= 10
		;
	}

	// 郵便番号っぽいか
	public static function is_zip($value) {
		return !!preg_match('/^\d{3}-?\d{4}$/', $value);
	}

	/**
	 * Eメールアドレスっぽいか
	 */
	public static function is_email($email, $domain_check=false) {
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
	 * 日付っぽいか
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
	public static function is_date($date_or_year, $month=null, $day=null) {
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
	 * 時間っぽいか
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
	public static function is_time($hour_or_year, $minute=null, $sec=null) {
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
	 * URLっぽいか
	 *
	 * @param string $url URL文字列
	 * ---
	 * ex.
	 * <?= \VD::is_url('https://example.com') ?'OK':'NG'?>
	 */
	public static function is_url(string $url, $domain_check=false) {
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
	 * 全角ひらがな＋空白のみで構成されているか
	 *
	 * @param string|null $value 判定対象の文字列（nullの場合は空文字列として扱う）
	 * @param bool        $allow_space 空白文字を許可するかどうか（デフォルト: true）
	 * @return bool       ひらがなと空白（許可時）のみで構成されていればtrue
	 * ---
	 * ex.
	 * is_hira($val)        # 全角ひらがな＋空白のみ
	 * is_hira($val, false) # 全角ひらがなのみ
	 */
	// public static function is_hira(string|null $value, bool $allow_space=true)
	public static function is_hira($value, $allow_space=true) {
		return !!preg_match('/^'.($allow_space ? '[\sぁ-んゔゝゞー]*' : '[ぁ-んゔゝゞー]*').'$/u', $value);
	}

	/**
	 * 全角カタカナまたは半角カタカナ＋空白のみで構成されているか
	 *
	 * @param string|null $value 判定対象の文字列（nullの場合は空文字列として扱う）
	 * @param bool        $allow_space 空白文字を許可するかどうか（デフォルト: true）
	 * @param string      $type カタカナの種類を指定（''=全角+半角, 'ZEN'=全角のみ, 'HAN'=半角のみ）
	 * @return bool       カタカナと空白（許可時）のみで構成されていればtrue
	 * ---
	 * ex.
	 * is_kata($val)              # 全角カタカナまたは半角カタカナ＋空白のみ
	 * is_kata($val, false)       # 全角カタカナまたは半角カタカナのみ
	 * is_kata($val, true, 'ZEN') # 全角カタカナ＋空白のみ
	 * is_kata($val, true, 'HAN') # 半角カタカナ＋空白のみ
	 * --- 補足
	 * 「・ーヷヸヹヺ」も許可される
	 */
	public static function is_kata($value, $allow_space=true, $type='') {
		$space = $allow_space ? '\s' : '';
		if     ('ZEN'===$type) $pattern = '/^['.$space.'ァ-ヶ・ー]*$/u';
		elseif ('HAN'===$type) $pattern = '/^['.$space.'ｦ-ﾟ]*$/u';
		else                   $pattern = '/^['.$space.'ァ-ヶ・ーｦ-ﾟ]*$/u';
		return !!preg_match($pattern, (string)$value);
	}

	// アクセス元IPを取得
	public static function get_access_ip() {
		$ip = explode(',', @$_SERVER['HTTP_X_FORWARDED_FOR'])[0] ?:
			@$_SERVER['HTTP_X_REAL_IP'] ?:
			@$_SERVER['HTTP_X_SAKURA_FORWARDED_FOR'] ?:
			@$_SERVER['HTTP_X_CLIENT_IP'] ?:
			@$_SERVER['HTTP_CF_CONNECTING_IP'] ?:
			@$_SERVER['REMOTE_ADDR'];
		return trim($ip);
	}

	// 文字列をバイト数に変換
	public static function convert_to_bytes($size) {
		$unit = strtoupper(substr($size, -1));
		$number = (float)substr($size, 0, -1);
		switch ($unit) {
			case 'G': return $number * 1024 * 1024 * 1024;
			case 'M': return $number * 1024 * 1024;
			case 'K': return $number * 1024;
			default: return $number; // 単位がない場合はそのまま
		}
	}

	// $keys配列からキー文字列を生成
	// ex. $keys = ['hoge', 'fuga'] -> 'hoge[fuga]'
	public static function keys_to_string(array $keys) {
		if (empty($keys)) return '';
		$first = array_shift($keys);
		return $first.($keys ? '['.implode('][', $keys).']' : '');
	}

	// mb_convert_kana()の配列対応版
	// public static function mb_convert_kana_deep(mixed $values) {
	public static function mb_convert_kana_deep($values, $mode) {
		if(is_array($values)||is_object($values)) {
			array_walk_recursive(
				$values,
				function(&$v) use($mode) {
					if(!is_string($v)) return;
					$v = mb_convert_kana($v, $mode);
				}
			);
			return $values;
		} else {
			return mb_convert_kana((string)$values, $mode);
		}
	}

	// 値の正規化
	public static function normalize($data) {
		if(!is_scalar($data)) return $data;

		// 値の前後トリム除去（全角などの空白文字も対象）
		$data = preg_replace('/^\s+|\s+$/u', '', $data);

		// 改行コードは全て\nに統一
		$data = preg_replace('/\r\n|\r|\n/', "\n", $data);

		return $data;
	}
}

/**
 * ポリフィル
 * -------------------------------------------------------------------------------------------------
 */

 if (!function_exists('random_bytes')) {
	function random_bytes($length) {
		if (!is_int($length) || $length < 1) throw new InvalidArgumentException('Length must be a positive integer');
		if (function_exists('openssl_random_pseudo_bytes')) {
			$bytes = openssl_random_pseudo_bytes($length, $crypto_strong);
			if ($bytes !== false && $crypto_strong === true) return $bytes;
		}
		// フォールバック: /dev/urandom
		if (file_exists('/dev/urandom') && is_readable('/dev/urandom')) {
			$fp = fopen('/dev/urandom', 'rb');
			$bytes = fread($fp, $length);
			fclose($fp);
			if ($bytes !== false && strlen($bytes) === $length) return $bytes;
		}
		throw new RuntimeException('No suitable random source available');
	}
}

/**
 * エイリアス関数定義
 * -------------------------------------------------------------------------------------------------
 */

 if(!function_exists('__H')) {
	/**
	 * HTMLエスケープを行う
	 *
	 * @param string|null $string エスケープ対象の文字列。nullの場合は空文字として扱う。
	 *
	 * 【使用例】
	 *   - \VD::h(@$_POST['onamae'])  // 値をHTMLエスケープ
	 *   - __H(@$_POST['onamae'])     // エイリアス関数（衝突注意）
	 */
	function __H($string) { return \VD::h(...func_get_args()); }
};

if(!function_exists('__LENGTH')) {
	/**
	 * Validy要素名を指定して文字個数を返す。配列指定で直接値も指定可能。下層の配列は再起して文字個数の合計を返す。
	 *
	 * @param string|array $name キー名（例: 'onamae'）または直接値（例: ['abc']）。下層の配列は再起して合計長。
	 * @param string|null $charset 文字コード（省略時は UTF-8）
	 *
	 * 【使用例】
	 *   - \VD::length('onamae')         // $_POST['onamae'] などを参照
	 *   - __LENGTH('onamae')            // 上と同様、別名関数
	 *   - __LENGTH([@$_POST['onamae']]) // 値を直接指定する
	 *   - __LENGTH([[1,2,3]])           // 配列全体の合計文字数をカウント
	 */
	function __LENGTH($name, $charset='UTF-8') { return \VD::length(...func_get_args()); }
};

if(!function_exists('__HIDDENS')) {
	/**
	 * hidden要素をすべて出力する
	 *
	 * @param array $form フォームデータ配列。連想配列のキーと値が <input type="hidden"> に変換される。
	 *
	 * 【使用例】
	 *   - \VD::hiddens($_POST)     // フォームデータ全体を hidden として出力
	 *   - __HIDDENS($_POST)        // エイリアス関数（衝突注意）
	 */
	function __HIDDENS($data=null, $prefix='') { return \VD::hiddens(...func_get_args()); }
};

if(!function_exists('__VALUED')) {
	/**
	 * 指定キーのフォーム値をエスケープして出力する
	 *
	 * @param string       $name   フォーム要素名。配列指定した場合は値そのものとして扱う。
	 * @param string       $glue   配列値の場合の連結文字（省略可）
	 * @param string       $cap    配列値の各行に付ける接頭文字（省略可）
	 * @param bool         $esapce エスケープするかどうか（通常 true）
	 *
	 * ※ 多階層配列も対応。値はすべてフラット化して連結される。
	 *
	 * 【使用例】
	 *   - \VD::valued('onamae')                   // 単一のフォーム値を取得
	 *   - __VALUED('onamae')                      // エイリアス関数（衝突注意）
	 *
	 * 【配列データの場合】
	 *   - __VALUED('colors', '<br>')              // 改行タグで連結
	 *   - __VALUED('colors', "\n", '・')          // 各行に「・」を付けて改行連結
	 *
	 * 【スカラデータの場合】
	 *   - __VALUED('onamae')                      // 通常の値出力
	 *   - __VALUED('onamae', ' 様')               // 値が存在すれば末尾に「 様」を追加
	 *   - __VALUED('onamae', ' 様', 'Dear ')      // 頭に「Dear 」末尾に「 様」
	 *
	 * 【直接値を渡す場合】
	 *   - __VALUED([$entry->name])                // [0]の値を直接扱う（※変数では不可）
	 */
	function __VALUED($name, $glue=null, $cap=null) { return \VD::valued(...func_get_args()); }
};

if(!function_exists('__VALUED_RAW')) {
	/**
	 * 指定キーのフォーム値をエスケープせずに出力する（メールテンプレートやCSV出力向け）
	 *
	 * @param string $name フォーム要素名。配列指定した場合は値そのものとして扱う。
	 * @param string $glue 配列値の場合の連結文字（省略可）
	 * @param string $cap  配列値の各行に付ける接頭文字（省略可）
	 *
	 * ※ 多階層配列も対応。値はすべてフラット化して連結される。
	 *
	 * 【使用例】
	 *   - \VD::valued_raw('content')     // エスケープなしで出力
	 *   - __VALUED_RAW('content')        // エイリアス関数（衝突注意）
	 */
	function __VALUED_RAW($name, $glue=null, $cap=null) { return \VD::valued_raw(...func_get_args()); }
};

if(!function_exists('__CHECKED')) {
	/**
	 * 条件に一致すれば ' checked' を出力する
	 *
	 * @param string      $name  フォーム要素名、または真偽値を直接渡す
	 * @param string|null $value チェック対象の値（省略時は真偽判定モード）
	 *
	 * 複数選択の場合も `[]` の指定は不要。内部で配列を自動的に処理する。
	 *
	 * 【使用例】
	 *   - <input type="checkbox" name="gender" value="女性"<?= \VD::checked('gender', '女性') ?> >
	 *     // $_POST['gender'] が '女性' の場合に checked を出力
	 *
	 *   - <input type="checkbox" name="gender" value="女性"<?= \VD::checked('女性' === @$_POST['gender']) ?> >
	 *     // 真偽値として直接判定する場合（第1引数のみ）
	 *
	 *   - __CHECKED('gender', '女性')             // エイリアス（衝突注意）
	 *   - __CHECKED('女性' === @$_POST['gender']) // エイリアス＋真偽モード
	 *
	 *   - <input type="checkbox" name="colors[]" value="赤"<?= __CHECKED('colors','赤') ?> >
	 *     // 配列POSTデータでも自動で判定される
	 */
	function __CHECKED($name, $value=null) { return \VD::checked(...func_get_args()); }
};

if(!function_exists('__SELECTED')) {
	/**
	 * 条件に一致すれば ' selected' を出力する
	 *
	 * @param string      $name  フォーム要素名、または真偽値を直接渡す
	 * @param string|null $value 選択対象の値（省略時は真偽判定モード）
	 *
	 * 【使用例】
	 *   - <option value="1"<?= \VD::selected('hoge', 1) ?>>1</option>
	 *     // $_POST['hoge'] が 1 の場合に selected を出力
	 *
	 *   - <option value="1"<?= \VD::selected(1 === (int)@$_POST['hoge']) ?>>1</option>
	 *     // 真偽値として直接判定する場合（第1引数のみ）
	 *
	 *   - __SELECTED('hoge', 1)                        // エイリアス（衝突注意）
	 *   - __SELECTED(1 === (int)@$_POST['hoge'])       // エイリアス＋真偽モード
	 */
	function __SELECTED($name, $value) { return \VD::selected(...func_get_args()); }
};

if(!function_exists('__CSRF_GEN')) {
	/**
	 * 指定フォーム用のCSRFトークンを生成して返す
	 *
	 * @param string $form_slug フォーム識別子（省略時は 'vd-form'）
	 *
	 * 【使用例】
	 *   - <input type="hidden" name="_csrf" value="<?= __CSRF_TOKEN() ?>">
	 *     // デフォルト識別子でトークンを出力
	 *
	 *   - <input type="hidden" name="_csrf" value="<?= \VD::csrf_generate('contact') ?>">
	 *     // 'contact' フォーム専用のトークンを出力
	 */
	function __CSRF_GEN($form_slug='vd-form') { return \VD::csrf_generate(...func_get_args()); }
};

if(!function_exists('__CSRF_AUTH')) {
	/**
	 * 指定フォーム用のCSRFトークンが有効かを検証する
	 *
	 * @param string $csrf_token フォームから送信されたCSRFトークン
	 * @param string $form_slug  フォーム識別子（省略時は 'vd-form'）
	 *
	 * 【使用例】
	 *   - if (__CSRF_AUTH($formdata['_csrf'], 'contact')) die('CSRF token is invalid');
	 *     // エイリアス関数で検証（衝突注意）
	 *
	 *   - if (\VD::csrf_auth($formdata['_csrf'], 'contact')) die('CSRF token is invalid');
	 *     // 名前付きフォームのトークンを検証
	 */
	function __CSRF_AUTH($csrf_token, $form_slug='vd-form') { return \VD::csrf_auth(...func_get_args()); }
};

if(!function_exists('__CSRF_CLEAR')) {
	/**
	 * 指定フォーム用のCSRFトークンをクリア（破棄）し、削除前のトークンを返す
	 *
	 * @param string $form_slug フォーム識別子（省略時は 'vd-form'）
	 *
	 * 【使用例】
	 *   - __CSRF_CLEAR('contact');         // エイリアス関数でトークンを破棄
	 *   - \VD::csrf_clear('contact');      // 明示的にフォーム識別子を指定して削除
	 */
	function __CSRF_CLEAR($form_slug='vd-form') { return \VD::csrf_clear(...func_get_args()); }
};
