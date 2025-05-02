<?php

// 定数宣言
define('VALIDY_PHP_VERSION', '1.0.13');
if(!defined('__N')) define('__N', "\n");

// セッション開始 for CSRF token
@session_start();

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

	global $formdata;
	global $rawdata;

	// POST通信ならフォームデータを生成しておく
	// $formdata = 階層版
	// $rawdata  = フラット版
	// ↑ それぞれのデータは同じ値へのリファレンスを持つ
	if ('POST'===@$_SERVER['REQUEST_METHOD']) {
		$formdata = $_POST;
		\VD::flatten_with_reference($formdata, $rawdata);
	}

	// 値の正規化（空白トリム、改行コードの統一等）
	$formdata = (array)$formdata;
	array_walk_recursive($formdata, function(&$item) {
		$item = \VD::normalize($item);
	});

	// POSTリクエストのサイズをチェック
	$postMaxSize = ini_get('post_max_size');
	if (isset($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > \VD::convert_to_bytes($postMaxSize)) {
		die("エラー: POSTデータのサイズが制限（{$postMaxSize}）を超えています。");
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
		if (!isset($rules)) $rules = [];
		$rules_filepath = __DIR__ . '/rules/' . $_VD['rule_file'] . '.php';
		if (!file_exists($rules_filepath)) throw new \Exception('rules `'.$_VD['rule_file'].'` not found.');
		include_once $rules_filepath;

		// 受信データのデコード
		parse_str(@$_POST['encoded_formdata'], $formdata);
		$_VD['adds'] = $formdata['_vd_adds'] ? json_decode($formdata['_vd_adds'], true) : null;
		unset($formdata['_vd_adds']);

		// $formdataと$rawdataとのリファレンス連結
		\VD::flatten_with_reference($formdata, $rawdata);
		$original_rawdata = unserialize(serialize($rawdata));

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
		$_vd_adds = @$_POST['_vd_adds'] ? json_decode(stripslashes(trim($_POST['_vd_adds'], '"')), true) : null;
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
	// public static function csrf_generate(string $form_slug='vd-form')
	public static function csrf_generate($form_slug='vd-form')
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
	// public static function csrf_auth(string $csrf_token, string $form_slug='vd-form')
	public static function csrf_auth($csrf_token, $form_slug='vd-form')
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
	// public static function csrf_clear(string $form_slug = 'vd-form')
	public static function csrf_clear($form_slug='vd-form')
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
	// public static function h(string|null $string)
	public static function h($string)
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
	// public static function hiddens(array|null $data=null, string $prefix=''): string
	public static function hiddens($data=null, $prefix='')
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
	 * @param bool $esapce エスケープするかどうか。通常はtrue
	 * ※一応、多階層も対応。出力処理時はフラット化して連結する
	 * ---
	 * ex.
	 * <?= \VD::valued('onamae')) ?>
	 * またはエイリアス__VALUED()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 * <?= __VALUED('onamae') ?>
	 * ex. 配列データの場合
	 * <?= __VALUED('colors', '<br>') ?>
	 * <?= __VALUED('colors', "\n", '・') ?>
	 * ex. スカラデータの場合
	 * <?= __VALUED('onamae') ?>
	 * <?= __VALUED('onamae', ' 様') ?> // 入っていれば「 様」が末尾に付く
	 * <?= __VALUED('onamae', ' 様', 'Dear ') ?> // 入っていれば「 様」が末尾に「Dear 」が頭に付く
	 * <?= __VALUED([$entry->name]) ?> // 配列にすると[0]の値を直接のデータ値として扱う。__VALUED($entry->name)ではダメなので注意。
	 */
	// public static function valued(string $name, string|null $glue=null, string|null $cap=null, bool $escape=true)
	public static function valued($name, $glue=null, $cap=null, $escape=true)
	{
		global $formdata;
		global $rawdata;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name]) // そうでなければ$_POSTのキー名として扱う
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

	/**
	 * 指定キーのフォーム値をエスケープせず出力
	 *
	 * @param string $name フォーム要素名
	 * @param string $glue 配列の場合に指定された場合、この文字で連結する
	 * @param string $cap 配列の場合に指定された場合、各行の先頭に付与する文字
	 * ※一応、多階層も対応。出力処理時はフラット化して連結する
	 * ---
	 * ex.
	 * <?= \VD::valued_raw('content')) ?>
	 * またはエイリアス__VALUED_RAW()が利用可能。ただしこちらは同名の関数が先にあった場合は使えない。
	 */
	// public static function valued_raw(string $name, string|null $glue=null, string|null $cap=null)
	public static function valued_raw($name, $glue=null, $cap=null)
	{
		return self::valued($name, $glue, $cap, false);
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
	// public static function checked($name, string|null $value=null)
	public static function checked($name, $value=null)
	{
		global $formdata;
		global $rawdata;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(1===func_num_args()) return $data ? ' checked' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' checked' : '';
		} else {
			return (string)$data===(string)$value ? ' checked' : '';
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
	// public static function selected(string $name, string $value)
	public static function selected($name, $value)
	{
		global $formdata;
		global $rawdata;
		$data = is_array($name)
			? $name[0] // 第一引数が配列なら配列[0]を直接のデータ値として扱う
			: (isset($rawdata[$name]) ? $rawdata[$name] : @$formdata[$name]) // そうでなければ$_POSTのキー名として扱う
		;
		if(1===func_num_args()) return !!$name ? ' selected' : '';
		if(is_array($data)) {
			return in_array($value, $data) ? ' selected' : '';
		} else {
			return (string)$data===(string)$value ? ' selected' : '';
		}
	}

	// 全角に変換
	// public static function to_zen(string|array|null $value)
	public static function to_zen($value)
	{
		return self::mb_convert_kana_deep($value, 'ASKV');
	}

	// 半角に変換
	// public static function to_han(string|array|null $value)
	public static function to_han($value)
	{
		return self::mb_convert_kana_deep($value, 'ask');
	}

	// 全角ひらがなに変換
	// public static function to_hira(string|array|null $value)
	public static function to_hira($value)
	{
		return self::mb_convert_kana_deep($value, 'HVc');
	}

	// 全角カタカナに変換
	// public static function to_kata(string|array_null $value)
	public static function to_kata($value)
	{
		return self::mb_convert_kana_deep($value, 'KVC');
	}

	// 半角数字に変換
	// public static function to_num(string|array|null $value)
	public static function to_num($value)
	{
		return self::mb_convert_kana_deep($value, 'rnas');
	}

	// 値は空か（配列の場合、全て空の場合にのみ true を返す）
	// public static function is_empty(mixed $value)
	public static function is_empty($value)
	{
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
	// public static function has_empty(mixed $value)
	public static function has_empty($value)
	{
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
	// public static function is_num(string $value)
	public static function is_num($value)
	{
		return !!preg_match('/^-?\d+(\.\d+)?$/', $value);
	}

	// 電話番号っぽいか
	// public static function is_tel(string $value)
	public static function is_tel($value)
	{
		return
			!!preg_match('/^\+?\d{1,4}[-\s]?\(?\d{2,4}\)?[-\s]?\d{2,4}[-\s]?\d{3,4}$/', $value)
			&&
			strlen(preg_replace('/[-\s\(\)]/', '', $value)) >= 10
		;
	}

	// 郵便番号っぽいか
	// public static function is_zip(string $value)
	public static function is_zip($value)
	{
		return !!preg_match('/^\d{3}-?\d{4}$/', $value);
	}

	/**
	 * Eメールアドレスっぽいか
	 */
	// public static function is_email(string $email, $domain_check=false)
	public static function is_email($email, $domain_check=false)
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
	// public static function is_date(string|int $date_or_year, int $month=null, int $day=null)
	public static function is_date($date_or_year, $month=null, $day=null)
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
	// public static function is_time(string|int $hour_or_year, int $minute=null, int $sec=null)
	public static function is_time($hour_or_year, $minute=null, $sec=null)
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
	public static function is_hira($value, $allow_space=true)
	{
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
	// public static function is_kata(string|null $value, bool $allow_space=true, string $type='')
	public static function is_kata($value, $allow_space=true, $type='')
	{
		$space = $allow_space ? '\s' : '';
		if     ('ZEN'===$type) $pattern = '/^['.$space.'ァ-ヶ・ー]*$/u';
		elseif ('HAN'===$type) $pattern = '/^['.$space.'ｦ-ﾟ]*$/u';
		else                   $pattern = '/^['.$space.'ァ-ヶ・ーｦ-ﾟ]*$/u';
		return !!preg_match($pattern, (string)$value);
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
if(!function_exists('__H')) { function __H($string) {
	//  return \VD::h(...func_get_args()); }
	return call_user_func_array(['VD', 'h'], func_get_args());
}};
if(!function_exists('__HIDDENS')) { function __HIDDENS($data=null, $prefix='') {
	// return \VD::hiddens(...func_get_args()); }
	return call_user_func_array(['VD', 'hiddens'], func_get_args());
}};
if(!function_exists('__VALUED')) { function __VALUED($name, $glue=null, $cap=null) {
	// return \VD::valued(...func_get_args()); }
	return call_user_func_array(['VD', 'valued'], func_get_args());
}};
if(!function_exists('__VALUED_RAW')) { function __VALUED_RAW($name, $glue=null, $cap=null) {
	// return \VD::valued_raw (...func_get_args()); }
	return call_user_func_array(['VD', 'valued_raw'], func_get_args());
}};
if(!function_exists('__CHECKED')) { function __CHECKED($name, $value=null) {
	// return \VD::checked (...func_get_args()); }
	return call_user_func_array(['VD', 'checked'], func_get_args());
}};
if(!function_exists('__SELECTED'))   { function __SELECTED($name, $value) {
	// return \VD::selected (...func_get_args()); }
	return call_user_func_array(['VD', 'selected'], func_get_args());
}};
if(!function_exists('__CSRF_GEN'))   { function __CSRF_GEN($form_slug='vd-form') {
	// return \VD::csrf_generate(...func_get_args()); }
	return call_user_func_array(['VD', 'csrf_generate'], func_get_args());
}};
if(!function_exists('__CSRF_AUTH'))  { function __CSRF_AUTH($csrf_token, $form_slug='vd-form') {
	// return \VD::csrf_auth (...func_get_args()); }
	return call_user_func_array(['VD', 'csrf_auth'], func_get_args());
}};
if(!function_exists('__CSRF_CLEAR')) { function __CSRF_CLEAR($form_slug='vd-form') {
	// return \VD::csrf_clear (...func_get_args()); }
	return call_user_func_array(['VD', 'csrf_clear'], func_get_args());
}};

// 古いPHP向けに random_bytes() のポリフィル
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
