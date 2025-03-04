<?php

@session_start(); // for CSRF token

// POSTリクエストのサイズをチェック
if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > 8388608) {
    die("エラー: POSTデータのサイズが制限（8MB）を超えています。");
}

/**
 * JSからのバリデーション開始
 */
// require や include されてきた場合
if (debug_backtrace()) {

	// POST通信ならフォームデータを生成しておく
	// $formdata = 階層版
	// $rawdata  = フラット版
	// ↑ それぞれのデータは同じ値へのリファレンスを持つ
	if ('POST'===@$_SERVER['REQUEST_METHOD']) {
		$formdata = $_POST;
		\VD::flatten_with_reference($formdata, $rawdata);
	}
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
		if (!isset($rules)) $rules = [];
		$rules_filepath = __DIR__ . '/rules/' . $_VD['rule_file'] . '.php';
		if (!file_exists($rules_filepath)) throw new \Exception('rules `'.$_VD['rule_file'].'` not found.');
		include_once $rules_filepath;

		// 受信データのデコード
		parse_str(@$_POST['encoded_formdata'], $formdata);
		$_VD['adds'] = $formdata['_vd_adds'] ? json_decode($formdata['_vd_adds'], true) : null;
		unset($formdata['_vd_adds']);
		// $_VD = array_merge($_VD, $_vd_adds);

		// $formdataと$rawdataとのリファレンス連結
		\VD::flatten_with_reference($formdata, $rawdata);
		$original_rawdata = unserialize(serialize($rawdata));

		// 値の前後トリム除去（全角などの空白文字も対象）
		array_walk_recursive($formdata, function (&$item) {
			$item = preg_replace('/^\s+|\s+$/u', '', $item);
		});

		// ファイルアップロードの場合はここでPHPシステム設定のファイル制限のチェックを行う
		$upload_max_filesize = \VD::convert_to_bytes(ini_get('upload_max_filesize'));
		$post_max_size = \VD::convert_to_bytes(ini_get('post_max_size'));
		$toal_size = 0;
		if(count((array)$_VD['adds']['files'])) {
			foreach ($_VD['adds']['files'] as $name=>$data) {
				if(!isset($data['files'])) continue;
				foreach($data['files'] as $info) {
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
		$vd = new \VD($formdata, $rawdata, $rules, $_VD['adds']);
		$vd->do_validate();
		$_VD['rawdata'] = $vd->rawdata;
		$_VD['formdata_json'] = json_encode($vd->formdata);
		$_VD['errors'] = array_merge((array)@$_VD['errors'], (array)$vd->errors);

		// 差分情報を見つける
		$_VD['changed'] = [];
		foreach ($original_rawdata as $key=>$value) {
			if(isset($_VD['adds']['files'][\VD::remove_brackets($key)])) continue; // file要素は除外
			if($value!==@$_VD['rawdata'][$key]) {
				// $_VD['changed'][] = \VD::remove_brackets($key);
				// $_VD['changed'][] = in_array(\VD::remove_brackets($key), $_VD['adds']['empty_brackets'])
				$_VD['changed'][] = isset($rules[\VD::remove_brackets($key).'[]'])
					? preg_replace('/\[[^\[\]]+\]$/', '', $key)
					: $key
				;
			}
		}
		foreach ($_VD['rawdata'] as $key=>$value) {
			if(isset($_VD['adds']['files'][\VD::remove_brackets($key)])) continue; // file要素は除外
			if(!array_key_exists($key, $original_rawdata) && \VD::is_empty($value)) continue;
			if(!array_key_exists($key, $original_rawdata) || $original_rawdata[$key]!==$value) {
				// $_VD['changed'][] = in_array(\VD::remove_brackets($key), $_VD['adds']['empty_brackets'])
				$_VD['changed'][] = isset($rules[\VD::remove_brackets($key).'[]'])
					? preg_replace('/\[[^\[\]]+\]$/', '', $key)
					: $key
				;
			}
		}
		$_VD['changed'] = array_unique($_VD['changed']);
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
	public $formdata       = [];
	public $rawdata        = [];
	public $rules          = [];
	public $groups         = [];
	// public $empty_brackets = [];
	public $files          = [];
	public $errors         = [];

	// コンストラクタ
	public function __construct(array $formdata, array $rawdata, array $rules, array|null $adds)
	{
		$this->formdata       = $formdata;
		$this->rawdata        = $rawdata;
		$this->rules          = $rules;
		$this->groups         = @$adds['groups'] ?: [];
		// $this->empty_brackets = @$adds['empty_brackets'] ?: [];
		$this->files          = @$adds['files'] ?: [];
		$this->errors         = [];
	}

	// バリデート実行
	public function do_validate()
	{
		// 追加情報まとめ
		$adds = [
			'groups'         => &$this->groups,
			// 'empty_brackets' => &$this->empty_brackets,
			'files'          => &$this->files,
		];

		// ルール定義を回す
		foreach ($this->rules as $rulekey=>$func) {
			$is_processed = false;

			// empty_brackets情報にルールキーがリストされていれば name="~[]" の要素なので配列として扱う
			// $array_values_mode = in_array($rulekey, $this->empty_brackets);
			// ルールキーの末尾が`[]`なら配列として扱う
			$array_values_mode = !!preg_match('/\[\]$/', $rulekey);
			if($array_values_mode) $rulekey = preg_replace('/\[\]$/', '', $rulekey);

			// $valueをセットする際に調整する関数（ファイル等であればそのデータをセットする）
			$adujst_func = function(&$value, $keys, &$formdata, &$errors, &$adds) use($rulekey, $func, $array_values_mode) {
				// ファイル要素の場合、data-vd-filedata にセットされた情報をもとに $value にセットする
				if(isset($adds['files'][$rulekey])) {
					$value = $array_values_mode
						? @$adds['files'][$rulekey]['files']
						: @$adds['files'][$rulekey]['files'][0]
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
							$values[] = $_value;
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
		$this->rawdata = null;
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
		$_vd_adds = @$_POST['_vd_adds'] ? json_decode($_POST['_vd_adds'], true) : null;
		global $formdata;
		global $rawdata;
		global $rules;
		$vd = new self(
			$formdata,
			$rawdata,
			$rules,
			$_vd_adds
		);
		$vd->do_validate();
		$_POST = array_merge($_POST, $rawdata);
		return $vd->errors;
	}

	/**
	 * CSRFトークンを作成して出力
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * <input type="hidden" name="_csrf" value="<?= __CSRF_TOKEN() ?>">
	 * <input type="hidden" name="_csrf" value="<?= \VD::csrf_generate('contact') ?>">
	 */
	public static function csrf_generate(string $form_slug = 'vd-form')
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
	 * if(__CSRF_AUTH($formdata['_csrf'], 'contact') die('CSRF token is invalid');
	 * if(\VD::csrf_auth($formdata['_csrf'], 'contact')) die('CSRF token is invalid');
	 */
	public static function csrf_auth(string $csrf_token, string $form_slug = 'vd-form')
	{
		return @$_SESSION['_csrf_token'][$form_slug] === $csrf_token;
	}

	/**
	 * CSRFトークンをクリア
	 * 
	 * @param string $form_slug フォームの識別子
	 * ---
	 * ex.
	 * __CSRF_CLEAR('contact');
	 * \VD::csrf_clear('contact');
	 */
	public static function csrf_clear(string $form_slug = 'vd-form')
	{
		$k = $_SESSION['_csrf_token'][$form_slug];
		unset($_SESSION['_csrf_token'][$form_slug]);
		return $k;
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
	// public static function hiddens(array $data, string $prefix = ''): string {
	// 	$html = '';
	// 	foreach ($data as $key => $value) {
	// 		// 数値インデックスなら [] を使う
	// 		$isNumeric = is_int($key);
	// 		$name = $prefix
	// 			? ($isNumeric ? "{$prefix}[]" : "{$prefix}[{$key}]")
	// 			: $key;
	// 		if (is_array($value)) {
	// 			$html .= self::hiddens($value, $name);
	// 		} else {
	// 			$html .= sprintf(
	// 				'<input type="hidden" name="%s" value="%s">' . "\n",
	// 				htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
	// 				htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
	// 			);
	// 		}
	// 	}
	// 	return $html;
	// }

	// TODO: 検証中..
	public static function hiddens(array|null $data=null, string $prefix = ''): string
	{

		// フォームデータ更新
		global $formdata;
		global $rawdata;
		\VD::flatten_with_reference($formdata, $rawdata);

		// 再帰しながらデータ展開
		if(!isset($data)) $data = $rawdata;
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
						htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
						htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
					);
				}
			}
		};
		$_recursive($data, $prefix);
		return $html;
	}

		/**
	 * 指定キーのフォーム値をエスケープして出力
	 * 
	 * @param string $name フォーム要素名
	 * @param string $glue 配列の場合に指定された場合、この文字で連結する
	 * @param string $cap 配列の場合に指定された場合、各行の先頭に付与する文字
	 * ※一応、多階層も対応。出力処理時はフラット化して連結する
	 * ---
	 * ex.
	 * <?= \VD::valued('onamae')) ?>
	 * またはエイリアス__VALUED()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <?= __VALUED('onamae') ?>
	 * ex. 配列の場合１
	 * <?= __VALUED('colors', '<br>') ?>
	 * ex. 配列の場合２
	 * <?= __VALUED('colors', "\n", '・') ?>
	 */
	public static function valued(string $name, string|null $glue=null, string|null $cap=null)
	{
		global $formdata;
		global $rawdata;
		$data = isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name];
		if(is_array($data)) {
			// もし引数が１つなら各値をh()したデータを返す（多階層対応）
			if(1===func_num_args() || null===$glue) {
				array_walk_recursive($data, function(&$v) {
					$v = self::h($v);
				});
				return $data;
			}
			// もし引数が２つ以上なら各値をh()した上で連結した文字列を返す（多階層はフラット化して連結）
			else {
				$list = [];
				array_walk_recursive($data, function($v) use(&$list) {
					$list[] = $v;
				});
				return implode($glue, array_map(function($v) use($cap) { return ($cap?:'').self::h($v); }, $list));
			}
		} else {
			return self::h($data);
		}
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
	 * 複数選択の場合は`[]`の指定は不要なので注意
	 * <input type="checkbox" name="colors[]" value="赤"<?= __CHECKED('colors','赤') ?>>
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
	public static function selected(string $name, string $value)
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

	/**
	 * ファイル要素の data-vd-filedata 用出力
	 * ---
	 * ex.
	 * <input type="file" name="photo" data-vd-filedata="<?= \VD::filedata('photo') ?>">
	 */
	public static function filedata(string $name)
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

	// 全角に変換
	public static function to_zen(string|null $value)
	{
		return mb_convert_kana((string)$value, 'ASKV');
	}

	// 半角に変換
	public static function to_han(string|null $value)
	{
		return mb_convert_kana((string)$value, 'ask');
	}

	// 全角ひらがなに変換
	public static function to_hira(string|null $value)
	{
		return mb_convert_kana((string)$value, 'HVc');
	}

	// 全角カタカナに変換
	public static function to_kata(string|null $value)
	{
		return mb_convert_kana((string)$value, 'KVC');
	}

	// 半角数字に変換
	public static function to_num(string|null $value)
	{
		return mb_convert_kana((string)$value, 'rnas');
	}

	// 空か
	public static function is_empty(mixed $value)
	{
		return is_array($value)
			? !count((array)$value)
			: !strlen((string)$value)
		;
	}

	// 数値か
	public static function is_num(string $value)
	{
		return !!preg_match('/^-?\d+(\.\d+)?$/', $value);
	}

	// 電話番号っぽいか
	public static function is_tel(string $value)
	{
		return !!preg_match('/^\+?\d{1,4}[-\s]?\(?\d{1,4}\)?[-\s]?\d{1,4}[-\s]?\d{1,4}$/', $value);
	}

	/**
	 * Eメールアドレスっぽいか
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
	 * URLっぽいか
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

	// アクセス元IPを取得
	public static function get_access_ip()
	{
		$ip = explode(',', @$_SERVER['HTTP_X_FORWARDED_FOR'])[0] ?:
			@$_SERVER['HTTP_X_REAL_IP'] ?:
			@$_SERVER['HTTP_X_SAKURA_FORWARDED_FOR'] ?:
			@$_SERVER['HTTP_X_CLIENT_IP'] ?:
			@$_SERVER['HTTP_CF_CONNECTING_IP'] ?:
			@$_SERVER['REMOTE_ADDR'];
		return trim($ip);
	}

	// 文字列をバイト数に変換
	public static function convert_to_bytes($value) {
		$value = trim($value);
		$number = (float)substr($value, 0, -1);
		switch (strtolower($value[strlen($value)-1])) {
			case 'g': return $number * 1024 * 1024 * 1024;
			case 'm': return $number * 1024 * 1024;
			case 'k': return $number * 1024;
			default: return (int) $value;
		}
	}
}

/**
 * エイリアス関数定義
 * ---
 * __H()          -> \VD::h()
 * __HIDDENS()    -> \VD::hiddens()
 * __VALUED()     -> \VD::valued()
 * __CHECKED()    -> \VD::checked()
 * __SELECTED()   -> \VD::selected()
 * __CSRF_GEN()   -> \VD::csrf_generate()
 * __CSRF_AUTH()  -> \VD::csrf_auth()
 * __CSRF_CLEAR() -> \VD::csrf_clear()
 */
if(!function_exists('__H'))          { function __H(string|null $string)                                              { return \VD::h            (...func_get_args()); } };
if(!function_exists('__HIDDENS'))    { function __HIDDENS(array|null $data=null, string $prefix='')                   { return \VD::hiddens      (...func_get_args()); } };
if(!function_exists('__VALUED'))     { function __VALUED(string $name, string|null $glue=null, string|null $cap=null) { return \VD::valued       (...func_get_args()); } };
if(!function_exists('__CHECKED'))    { function __CHECKED($name, string|null $value=null)                             { return \VD::checked      (...func_get_args()); } };
if(!function_exists('__SELECTED'))   { function __SELECTED(string $name, string $value)                               { return \VD::selected     (...func_get_args()); } };
if(!function_exists('__CSRF_GEN'))   { function __CSRF_GEN(string $form_slug='vd-form')                               { return \VD::csrf_generate(...func_get_args()); } };
if(!function_exists('__CSRF_AUTH'))  { function __CSRF_AUTH(string $csrf_token, string $form_slug='vd-form')          { return \VD::csrf_auth    (...func_get_args()); } };
if(!function_exists('__CSRF_CLEAR')) { function __CSRF_CLEAR(string $form_slug='vd-form')                             { return \VD::csrf_clear   (...func_get_args()); } };
