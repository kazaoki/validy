
const VALIDY_JS_VERSION       = '1.0.24';
const VALIDY_ERROR_TEMPLATE   = '<div class="error" aria-live="{ERROR}">{ERROR}</div>';
const VALIDY_ERROR_PARENT_TAG = 'DIV,TD,DD,LI';
const VALIDY_WAIT_INTERVAL    = 100; // 画像の情報読み込みで完了したかチェックする間隔(ms)
let   VALIDY_CRITICAL         = false;
const VALIDY_INPUT_QUERY      = // 対象とする入力要素の条件を定義
	'INPUT[name]:not([data-vd-ignore]),'+
	'SELECT[name]:not([data-vd-ignore]),'+
	'TEXTAREA[name]:not([data-vd-ignore])'
;

// window.addEventListener('load', () => {
window.addEventListener('DOMContentLoaded', () => {

	// フォーム毎にValidyインスタンスを作成・セットアップ
	document.querySelectorAll('[data-vd]').forEach(form => {

		// cloak 消し
		form.querySelectorAll('[data-vd-cloak]').forEach(element=>element.style.display='none');

		// 初期化開始
		const validy = new Validy(form);
		validy.state_on(validy.states.init);

		// セットアップ
		validy.setup();
		validy.form.validy = validy; // フォームに validy インスタンスをセット

		// 初期化終了
		validy.state_off(validy.states.init);

		// リアクティブシステム等で要素が再生成された場合など、要素イベントが外れてしまうので自動的に再セットアップする。
		const observer = new MutationObserver(mutations => {
			let has_change = false;
			mutations.forEach(mutation => {
				mutation.addedNodes.forEach(node => {
					if(node.hasChildNodes()) has_change = true;
				});
			});
			if(has_change) validy.setup();
		});
		observer.observe(validy.form, { childList: true, subtree: true });

		// Hook 'ready': Validy 準備完了
		validy.hook_run('ready');

		// cloak 表示
		form.querySelectorAll('[data-vd-cloak]').forEach(element=>element.style.display='');
	});

	// data-vd-submit が指定されている要素に submit イベントを登録。戻る場合など。（フォームに data-vd 属性が無くてもOK）
	document.querySelectorAll('[data-vd-submit], [data-vd-submit-force]').forEach(element=>{
		element.addEventListener('click', event=>{
			event.preventDefault();
			event.stopPropagation();
			const form = element.closest('FORM');
			if(form) {
				if(element.hasAttribute('data-vd-submit-force')) {
					form.setAttribute('data-vd-ignore', '');
					form.action = element.getAttribute('data-vd-submit-force');
				} else {
					form.action = element.getAttribute('data-vd-submit');
				}
				form.dispatchEvent(new SubmitEvent('submit', { cancelable: true, bubbles: true, submitter: element })) && form.submit();
			}
		});
	});

	// data-vd-href が指定されている要素に click イベントを登録。GETで移動するボタンなど（フォームに data-vd 属性が無くてもOK）
	document.querySelectorAll('[data-vd-href]').forEach(element=>{
		element.addEventListener('click', event=>{
			event.preventDefault();
			event.stopPropagation();
			window.location = element.getAttribute('data-vd-href');
		});
	});

	// 画面暗転の関数用意しておく（フォームに data-vd 属性が無くてもOK）
	const overlay = document.createElement('div');
	overlay.className             = 'vd-overlay';
	overlay.style.position        = 'fixed';
	overlay.style.top             = '0';
	overlay.style.left            = '0';
	overlay.style.width           = '100%';
	overlay.style.height          = '100%';
	overlay.style.backgroundColor = '#12253687';
	overlay.style.zIndex          = '99999';
	overlay.style.cursor          = 'wait';
	overlay.style.transition      = 'opacity 0.3s ease';
	overlay.style.opacity         = '0';
	overlay.style.display         = 'none';
	document.body.appendChild(overlay);
	window.VALIDY_OVERLAY = function (mode=true) {
		// 暗転
		if(mode) {
			overlay.style.display = '';
			setTimeout(() => {
				overlay.style.opacity = '1';
			}, 0);
		}
		// 暗転解除
		else {
			overlay.style.opacity = '0';
			setTimeout(() => {
				overlay.style.display = 'none';
			}, 300);
		}
	}
});

// Validyクラス
class Validy {

	// コンストラクタ
	constructor(form) {
		this.form                   = form;
		this.errors                 = {};
		this.values                 = {};
		this.validator_url          = form.getAttribute('data-vd');
		this.partial                = form.getAttribute('data-vd-partial');
		this.error_template         = form.getAttribute('data-vd-error-template');
		this.error_parent_block_tag = form.getAttribute('data-vd-error-parent-tag');
		this.with_image_size        = form.hasAttribute('data-vd-with-image-size');
		this.hooks = {
			ready:             form.getAttribute('data-vd-hook-ready'),
			formSubmit:        form.getAttribute('data-vd-hook-form-submit'),
			formSubmitError:   form.getAttribute('data-vd-hook-form-submit-error'),
			formSubmitSuccess: form.getAttribute('data-vd-hook-form-submit-success'),
			prepareData:       form.getAttribute('data-vd-hook-prepare-data'),
			adjustData:        form.getAttribute('data-vd-hook-adjust-data'),
			beforeFetch:       form.getAttribute('data-vd-hook-before-fetch'),
			fetched:           form.getAttribute('data-vd-hook-fetched'),
			beforeUpdate:      form.getAttribute('data-vd-hook-before-update'),
			updated:           form.getAttribute('data-vd-hook-updated'),
			error:             form.getAttribute('data-vd-hook-error'),
		};
		this.states = {
			init:  form.getAttribute('data-vd-state-init')  || 'vd-init',
			valid: form.getAttribute('data-vd-state-valid') || 'vd-valid',
			ok:    form.getAttribute('data-vd-state-ok')    || 'vd-ok',
			ng:    form.getAttribute('data-vd-state-ng')    || 'vd-ng',
		};
	}

	// フォームのセットアップ
	setup() {

		// エラータグの自動用意（手動で用意されているものはそれ使う）
		const target_elements = [
			...[...this.form.querySelectorAll(VALIDY_INPUT_QUERY)].filter(el=>!el.closest('[data-vd-group]')), // 通常要素
			...this.form.querySelectorAll('[data-vd-group]'), // data-vd-group で囲まれた要素は親タグが代表
		];
		target_elements.forEach(element=>{
			const name = element.getAttribute('name')
				? element.name
				: element.getAttribute('data-vd-group')
			;
			if(
				this.form.querySelector(`[data-vd-error="${name}"]`) ||
				this.form.querySelector(`[data-vd-error="${this.remove_brackets(name, true)}"]`)
			) return;
			const error_element = document.createElement('div');
			error_element.setAttribute('data-vd-error', this.remove_brackets(name, true));
			const parent = this.closest_parent(element, this.error_parent_block_tag);
			if(parent) {
				parent.appendChild(error_element);
			} else {
				element.insertAdjacentElement('afterend', error_element); // なければその要素のすぐ次に追加
			}
		});

		// ファイル要素の場合、付加情報を data-vd-filedata 属性に自動セットするように
		this.form.querySelectorAll('[type=file]').forEach(element=>{
			element.hasAttribute('data-vd-filedata') || element.setAttribute('data-vd-filedata', '{}');
			element.removeEventListener('input', this.file_event_func); // 再セットアップ用に同じ既存イベントは削除
			element.addEventListener('input', this.file_event_func);
		});

		// 個別要素にバリデーション登録
		if('no'!==this.partial) {
			this.form.querySelectorAll(VALIDY_INPUT_QUERY).forEach(element=>{
				if(element.hasAttribute('data-vd-submit-only')) return;
				const fire_events = this.get_fire_events(element);
				fire_events.forEach(fire_event=>{
					element.removeEventListener(fire_event, this.validation_event_func); // 再セットアップ用に同じ既存イベントは削除
					element.addEventListener(fire_event, this.validation_event_func);
				});

				// 要素.valid(); でも個別バリデーション可能に。
				element.valid = ()=>{
					const name = element.getAttribute('name');
					if(name.length) this.valid(name);
				};
			});
		}

		// セットアップ済みならここで終了（ここまでは要素の再構築時に再実行されるように）
		if(this.form._setupped) return;

		// 全体送信(submit)イベントにバリデーション登録
		this.form.addEventListener('submit', async event=>{


			if(this.form.hasAttribute('data-vd-ignore')) {
				return 
			}

			// 標準イベント無効
			event.preventDefault();
			event.stopPropagation();

			// Hook 'formSubmit': 全体送信前に実行
			await this.hook_run('formSubmit', this.form);

			// 他ライブラリの反映もあるので次のタイミングに実施
			setTimeout(async ()=>{

				// 要素ごとのバリデーションが実行中のものがあれば何もしない
				// if(Array.from(this.form.querySelectorAll(VALIDY_INPUT_QUERY)).some(element=>element.is_validing)) return;

				// 該当フォームの state をすべてクリアしバリデート中のみにする
				this.state_clear();
				this.state_on('valid');

				// 画面暗転
				VALIDY_OVERLAY();

				// バリデーション実行
				const result = await this.validation(event.target, event.submitter);
				if(VALIDY_CRITICAL) return;

				// 表示を反映する対象要素をまとめる（全要素）
				const targets = [];
				this.form.querySelectorAll(VALIDY_INPUT_QUERY).forEach(element=>{
					const group_name = this.grouped_at(element);
					if(group_name) {
						if(!targets.includes(group_name)) targets.push(group_name);
					} else {
						if(!targets.includes(element.name)) targets.push(element.name);
					}
				});

				// カスタムエラータグも追加
				this.form.querySelectorAll('[data-vd-error]').forEach(element=>{
					const name = element.getAttribute('data-vd-error');
					if(!targets.includes(name)) targets.push(name);
				});

				// エラー反映
				this.update_errors(targets);

				// ステートクラス反映
				this.update_states(targets, result);

				// 該当フォームのバリデート中ステートの解除
				this.state_off('valid');

				// 問題なければフォーム送信
				if(result && !VALIDY_CRITICAL && !event.no_submit) {
					// event.submitter にnameとvalueがある場合、submitterのname/valueをhiddenにセットして送信
					if(event.submitter && event.submitter.name && event.submitter.value) {
						const hiddenInput = document.createElement('input');
						hiddenInput.type = 'hidden';
						hiddenInput.name = event.submitter.name;
						hiddenInput.value = event.submitter.value;
						this.form.appendChild(hiddenInput);
					}

					// Hook 'formSubmitSuccess': 全体送信時、エラーがなければ実行
					await this.hook_run('formSubmitSuccess', this.form);

					this.form.submit();
				} else {

					// Hook 'formSubmitError': 全体送信時、エラーがあれば実行
					await this.hook_run('formSubmitError', this.form);

					// 問題あれば最初のエラー要素までスクロール
					const error_elements = Array.from(this.form.querySelectorAll('[data-vd-error]')).filter(element=>element.textContent.trim()!=='');
					if(error_elements.length) {
						const first_visible_error_element = error_elements.reduce((prev, curr) => {
							return prev.getBoundingClientRect().top < curr.getBoundingClientRect().top ? prev : curr;
						});
						first_visible_error_element.scrollIntoView({
							behavior: 'smooth',
							block: 'center',
						});
					} else {
						// エラーがあるのに要素が見つからない場合、エラー内容をコンソールに出す
						if(this.errors.length) console.warn('Validy: ', this.errors);
					}

					// 画面暗転解除
					VALIDY_OVERLAY(false);
				}

			}, 0);
		});

		// フォームの reset() メソッドを書き換え、完全リセットに。
		// 例）document.querySelector('#form').reset();
		this.form.addEventListener('reset', event=>{
			event.preventDefault();
			event.stopPropagation();
			this.state_clear();
			document.querySelectorAll('[data-vd-error]').forEach(element=>element.innerHTML='');
		});

		// フォーム自体のセットアップ済み
		this.form._setupped = true;
	}

	// バリデーション実行
	async validation(target, submitter=null) {

		// アイテムが処理中なら無視（要素ごとのスイッチ）
		if(target.is_validing) return;
		target.is_validing = true;

		// data-vd-reading がなくなるまで待ち
		await new Promise(resolve=>{
			const wait_func = ()=>{
				if(this.form.querySelector('[data-vd-reading]')) return setTimeout(()=>{
					wait_func();
				},VALIDY_WAIT_INTERVAL);
				resolve();
			};
			wait_func();
		});

		// グループがあればまとめておく
		const groups = {};
		this.form.querySelectorAll('[data-vd-group]').forEach(element=>{
			const group_name = element.getAttribute('data-vd-group');
			if (element.children.length) {
				if(!groups[group_name]) groups[group_name] = [];
				element.querySelectorAll('[name]').forEach(child => groups[group_name].push(child.name));
			} else {
				groups[group_name] = [element.name];
			}
		});

		// ファイル要素があればまとめておく
		let files = {};
		this.form.querySelectorAll('[data-vd-filedata]').forEach(element=>{
			files[element.name.replace(/\[\]$/, '')] = JSON.parse(element.getAttribute('data-vd-filedata'));
		});

		// まとめたデータは hidden にセットしておく（確認画面とか通っても維持するよう）
		let vd_adds = this.form.querySelector('[name="_vd_adds"]');
		if(!vd_adds) {
			vd_adds = document.createElement('input');
			vd_adds.type = 'hidden';
			vd_adds.name = '_vd_adds';
			this.form.appendChild(vd_adds);
			vd_adds.value = JSON.stringify({groups:{}, files:{}});
		}
		if(Object.keys(groups).length || Object.keys(files).length) vd_adds.value = JSON.stringify({groups, files}); // 該当属性があれば値を書き換える（確認画面等では固定値なので書き換えない）

		// Hook 'prepareData': フォームデータ準備
		await this.hook_run('prepareData', this.form);

		// フォームデータ準備
		const formdata = new FormData(this.form);
		if (submitter?.name) {
			formdata.append(submitter.name, submitter.value);
		}
		const params = new URLSearchParams();
		formdata.forEach((value, key) => {
			params.append(key, value);
		});

		// Hook 'adjustData': フォームデータ調整
		await this.hook_run('adjustData', params);

		// 送信データ用意
		const body = new FormData();
		body.append('mode', 'ajax-validate');
		body.append('encoded_formdata', params.toString()); // application/x-www-form-urlencoded データ形式に変換

		// Hook 'beforeFetch': バリデーション前
		await this.hook_run('beforeFetch', body);

		let result = false;

		try {
			const response = await fetch(
				this.validator_url,
				{
					method: 'POST',
					body,
				}
			);
			const return_data = await response.json();
			if(return_data.fatal) {
				console.error('Validy PHP: ',return_data.fatal);
				VALIDY_CRITICAL = true;
				return result;
			}

			// Hook 'fetched': バリデーション後
			await this.hook_run('fetched', return_data);

			this.errors = return_data.errors;
			this.rawdata = return_data.rawdata;
			this.formdata = JSON.parse(return_data.formdata_json);
			this.changed = return_data.changed;

			// 結果値の検証
			result = 'FORM'===target.tagName
				? !Object.keys(this.errors).length // 全体のとき
				: !this.errors[target.name] // 個別のとき
			;

			// Hook 'beforeUpdate': 結果値のフォーム反映前
			await this.hook_run('beforeUpdate', return_data);

			// 入力値の反映
			if(Object.keys(this.changed).length) {
				Object.values(this.changed).forEach(name=>{ // 変更があった name のブレース無し文字列が回る ex.'mail[0]'->'mail'

					const targets = [];
					if(Object.keys(this.rawdata).find(key=>key===name || key.startsWith(name+'['))) {
						// name または name+'[' から始まるキーが this.rawdataにあればそのキーをそのまま name とした該当の要素を対象に更新
						this.form.querySelectorAll(`[name="${name}"], [name^="${name}["`).forEach(element=>{
							targets.push(element);
						});
					}

					switch (target.type) {
						case 'radio':
						case 'checkbox':
							targets.forEach((target, index)=>{
								target.checked = this.formdata[name].includes(target.value);
							});
							break;
						case 'select-multiple':
							targets.forEach((target, index)=>{
								Array.from(target.options).forEach(option_tag=>{
									option_tag.selected = this.formdata[name].includes(option_tag.value);
								});
							});
							break;
						default:
							// その他要素は value セットするのみ（selectもこれでOK）
							targets.forEach((target, index)=>{
								// rawdataにあればそれを利用
								if(target.name in this.rawdata) {
									target.value = this.rawdata[target.name];
								}
								// [] で終わるキーがあればそれを利用
								else if(target.name.match(/\[\]$/)) {
									target.value = this.formdata[name][index];
								}
							});
					}

					// リアクティブ用に input イベントを発火
					target.dispatchEvent(new Event('input', { bubbles: true }))
				});
			}

			// アイテムごとの処理中スイッチを無効に
			target.is_validing = false;

			// Hook 'beforeUpdate': 結果値のフォーム反映後
			await this.hook_run('updated', return_data);

		} catch(error) {
			// Hook 'error': バリデーションエラー
			await this.hook_run('error', this.formdata, error);
			console.warn(error);
			VALIDY_CRITICAL = true;
		} finally {
			return result;
		}
	}

	// エラー反映
	update_errors(targets) {

		// テンプレ等用意
		const template = this.error_template || VALIDY_ERROR_TEMPLATE;
		const clear_errors = name=>this.form.querySelectorAll(`[data-vd-error="${name}"]`).forEach(el=>el.innerHTML='');
		const escape_html = text=>String(text).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
		const show_error = (name, error)=>this.form.querySelectorAll(`[data-vd-error="${name}"]`).forEach(el=>el.innerHTML=template.replace(/\{ERROR\}/g, escape_html(error)));

		// エラー表示の反映
		targets.forEach(name=>{
			const name_empty_bracket = this.remove_brackets(name)+'[]';
			const name_no_bracket = this.remove_brackets(name);
			// エラーあるとき
			if(Object.keys(this.errors).length) {
				// name そのまま（例：data[XXX][999]
				if(this.errors[name]) {
					show_error(name, this.errors[name])
					return;
				}
				// name 空ブラケットに（例：data[]
				if(this.errors[name_empty_bracket]) {
					show_error(name, this.errors[name_empty_bracket])
					return;
				}
				// name ブラケット外し（例：data
				if(this.errors[name_no_bracket]) {
					show_error(name, this.errors[name_no_bracket])
					show_error(name_no_bracket, this.errors[name_no_bracket])
					return;
				}
			}
			// エラーない場合はクリア
			clear_errors(name);
			clear_errors(name_no_bracket);
		});
	}

	// ステートクラス反映
	update_states(targets) {
		targets.forEach(name=>{
			name = name.replace(/\[\]$/, '');
			this.form.querySelectorAll(`
				[name="${name}"],
				[name="${name}[]"],
				[data-vd-group="${name}"],
				[data-vd-group="${name}[]"],
				[data-vd-state="${name}"],
				[data-vd-state="${name}[]"]
			`).forEach(element=>{
				if(!this.errors[name]) {
					if(element.classList.contains(this.states.ng)) element.classList.remove(this.states.ng);
					element.classList.add(this.states.ok);
				} else {
					if(element.classList.contains(this.states.ok)) element.classList.remove(this.states.ok);
					element.classList.add(this.states.ng);
				}
			});
		});
	}

	// フック関数定義
	hook_run(hook, data, option) {
		const func = this.hooks[hook];
		if(func) {
			const result = eval(`(${func})`)(data);
			if(result) data = result;
		}
		if('error'===hook) console.error('Validy: ', option, data);
		return data;
	}

	// クラス状態(state)をクリアする
	state_clear(target_name) {
		const target = this.form.querySelector(`[name="${target_name}"]`);
		// 要素指定ならその要素のみ
		if(target) {
			// グループ所属要素ならそのグループ要素に対して
			this.group_or_element(target).classList.remove(...Object.values(this.states));
			// 指定要素のnameと同じ data-vd-state があればその要素も対象
			let name = this.grouped_at(target) || target_name;
			const alias = this.form.querySelector(`[data-vd-state="${name}"]`);
			if(alias) alias.classList.remove(...Object.values(this.states));
		}
		// 引数未指定ならフォーム含め包括する要素すべて対象
		else {
			this.form.classList.remove(...Object.values(this.states));
			this.form.querySelectorAll('[class]').forEach(element=>{
				element.classList.remove(...Object.values(this.states));
			});
		}
	}

	// クラス状態(state)を追加する
	state_on(state, target_name) {
		const target = this.form.querySelector(`[name="${target_name}"]`);
		if(target) {
			// 要素指定ならその要素（またはグループ）のみ
			this.group_or_element(target).classList.add(this.states[state]);
			// 指定要素のnameと同じ data-vd-state があればその要素も対象
			let name = this.grouped_at(target) || target_name;
			const alias = this.form.querySelector(`[data-vd-state="${name}"]`);
			if(alias) alias.classList.add(this.states[state]);
		}
		// 引数未指定ならフォーム自体に
		else this.form.classList.add(this.states[state]);
	}

	// クラス状態(state)を除去する
	state_off(state, target_name) {
		const target = this.form.querySelector(`[name="${target_name}"]`);
		if(target) {
			// 要素指定ならその要素（またはグループ）のみ
			this.group_or_element(target).classList.remove(this.states[state]);
			// 指定要素のnameと同じ data-vd-state があればその要素も対象
			let name = this.grouped_at(target) || target_name;
			const alias = this.form.querySelector(`[data-vd-state="${name}"]`);
			if(alias) alias.classList.remove(this.states[state]);
		}
		// 引数未指定ならフォーム自体に
		else this.form.classList.remove(this.states[state]);
	}

	// 親要素が <dd><td><div> のどれかになるまで辿る関数
	closest_parent (element, parent_tag_string) {
		const tags = (parent_tag_string || VALIDY_ERROR_PARENT_TAG).toUpperCase().split(/\W+/);
		while (element && !tags.includes(element.tagName)) {
			element = element.parentElement;
		}
		return element;
	}

	// 所属しているグループ名を返す（直近の祖先 data-validon-group を探す）
	grouped_at(element, return_element=false) {
		while (element && !element.hasAttribute('data-vd-group')) {
			element = element.parentElement;
		}
		if(element && element.hasAttribute('data-vd-group')) return return_element ? element : element.getAttribute('data-vd-group');
	}

	// 要素を指定すると、グループ所属ならそのグループ要素、そうでなければその要素自体を返す
	group_or_element(target) {
		const group = this.grouped_at(target, true);
		return group ? group : target;
	}

	// 配列要素の場合でも name 末尾の[]が取れてしまうので、ここで実際の要素nameを調べて復活させる
	restore_array_brackets(obj) {
		// 配列の場合（changed等）
		if(Array.isArray(obj)) {
			obj.forEach(key=>{
				if(!key.match(/\[\]$/)) {
					if(this.form.querySelector(`[name="${key}[]"]`)) {
						obj.push(key+'[]');
						delete obj[key];
					}
				}
			});
		}
		// オブジェクトの場合（rawdata,errors等）
		else {
			Object.keys(obj).forEach(key=>{
				if(!key.match(/\[\]$/)) {
					if(this.form.querySelector(`[name="${key}[]"]`)) {
						obj[key+'[]'] = obj[key];
						delete obj[key];
					}
				}
			});
		}
		return obj;
	}

	// 文字列からブラケット以降を削除する（第二引数が true なら空ブラケット`[]`のみ削除）
	remove_brackets(str, empty_bracket_only=false) {
		if(null===str) return;
		return empty_bracket_only
			? str.replace(/\[\]$/, '')
			: str.replace(/\[.*\]$/, '')
		;
	}

	// 要素を指定して発火すべきイベント名を返す
	get_fire_events(element) {
		// イベント強制指定があるか
		const force_event = element.getAttribute('data-vd-on') || '';
		// 発火イベント設定
		let fire_events = ['change', 'blur']; // 基本は change, blur で発火
		// data-vd-on が設定されていればそれを使う
		if(force_event) {
			fire_events = force_event.split(/\,\s*/);
		}
		// file要素は change のみ。blur があるとダイアログ開いた時点で発火してしまうため
		else if('file'===element.type) {
			fire_events = ['change'];
		}
		// // チェックボックス、ラジオボタンは change と blur
		// else if(['checkbox', 'radio'].includes(element.type)) {
		// 	fire_events = ['change', 'blur'];
		// }
		return fire_events;
	}

	// 要素名を指定して手動でバリデーションを実施（data-vd-submit-only が指定されてても実行可能）
	// document.querySelector('#form').validy.valid('count') // 要素指定
	// document.querySelector('#form').validy.valid() // 全体
	valid(name) {
		// 要素指定
		if(name) {
			const names = Array.isArray(name) ? name : [name];
			names.forEach(name=>{
				const target = this.form.querySelector(
					'INPUT[name="'+name+'"]:not([data-vd-ignore]),'+
					'SELECT[name="'+name+'"]:not([data-vd-ignore]),'+
					'TEXTAREA[name="'+name+'"]:not([data-vd-ignore])'
				);
				if(target) {
					this.validation_event_func({target});
				}
			});
		}
		// 全体
		else {
			const event = new Event('submit');
			event.no_submit = true;
			this.form.dispatchEvent(event);
		}
	}

	// ファイル要素専用イベント関数
	file_event_func = event => {
		const element = event.target;
		const filedata = JSON.parse(element.getAttribute('data-vd-filedata')||'{}');
		filedata.files = [];
		let completed = 0;
		Array.from(element.files).forEach(file=>{
			element.setAttribute('data-vd-reading', '');
			// 基本情報
			const fileinfo = {
				name: file.name,
				size: file.size,
				type: file.type,
			};
			// 画像ファイルの縦横サイズも自動取得する場合の処理追加
			if(this.with_image_size && file.type.match(/^image\//)) {
				const reader = new FileReader();
				reader.onload = e=>{
					const img = new Image();
					img.onload = ()=>{
						fileinfo.image_width = img.width;
						fileinfo.image_height = img.height;
						completed ++;
					}
					img.src = e.target.result;
				};
				reader.readAsDataURL(file);
			} else {
				completed ++;
			}
			filedata.files.push(fileinfo);
		});
		const wait_func = ()=>{
			if(completed!==element.files.length) return setTimeout(()=>{
				wait_func();
			},VALIDY_WAIT_INTERVAL);
			element.removeAttribute('data-vd-reading');
			element.setAttribute('data-vd-filedata', JSON.stringify(filedata));
		};
		wait_func();
	}

	// 個別イベント関数
	validation_event_func = event => {
		const group_name = this.grouped_at(event.target);

		setTimeout(async ()=>{

			// グループに所属している場合、フォーカス移動先と同じグループなら何も処理せず戻る
			if(group_name && group_name===this.grouped_at(this.form.querySelector('[name]:focus'))) return;

			// リレー要素が指定されている場合、ここでまとめておく
			const relay_names = event.target.getAttribute('data-vd-relay')
				? event.target.getAttribute('data-vd-relay').split(/\,\s*/)
				: null
			;

			// stateをすべてクリアしバリデート中のみにする
			this.state_clear(event.target.name);
			this.state_on('valid', event.target.name);

			// リレーのstateもクリア
			if(relay_names && relay_names.length) {
				relay_names.forEach(name=>this.state_clear(name));
			}

			// バリデーション実行
			await this.validation(event.target);

			// 表示を反映する対象要素名をまとめる
			const targets = [];
			if(group_name) {
				if(!targets.includes(group_name)) targets.push(group_name);
			} else {
				if(!targets.includes(event.target.name)) targets.push(event.target.name);
			}

			// リレーとして指定した要素もバリデート対象に含める
			if(relay_names && relay_names.length) {
				relay_names.forEach(name=>{
					if(!targets.includes(name)) targets.push(name);
				});
			}

			// エラー反映
			this.update_errors(targets);

			// ステートクラス反映
			this.update_states(targets);

			// stateを反映する
			this.state_off('valid', event.target.name);

		}, 0); // 次回のタイミングで実行しないと、最新フォーカスが正しく取れないので。
	}
}
