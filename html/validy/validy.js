
const VALIDY_ERROR_TEMPLATE   = '<div class="error" aria-live="{ERROR}">{ERROR}</div>';
const VALIDY_ERROR_PARENT_TAG = 'DIV,TD,DD';
const VALIDY_WAIT_INTERVAL    = 100; // 画像の情報読み込みで完了したかチェックする間隔(ms)
let VALIDY_CRITICAL           = false;

window.addEventListener('DOMContentLoaded', () => {

	// フォーム毎にValidyインスタンスを作成・セットアップ
	document.querySelectorAll('[data-vd]').forEach(form => {

		// 初期化開始
		const validy = new Validy(form);
		validy.state_on(validy.states.init);

		// セットアップ
		validy.setup();

		// 初期化終了
		validy.state_off(validy.states.init);

		// Hook 'ready': Validy 準備完了
		validy.hook_run('ready');
	});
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
			ready:        form.getAttribute('data-vd-hook-ready'),
			beforeFetch:  form.getAttribute('data-vd-hook-before-fetch'),
			fetched:      form.getAttribute('data-vd-hook-fetched'),
			beforeUpdate: form.getAttribute('data-vd-hook-before-update'),
			updated:      form.getAttribute('data-vd-hook-updated'),
			error:        form.getAttribute('data-vd-hook-error'),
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
			...[...this.form.querySelectorAll('[name]:not([type=hidden]')].filter(el=>!el.closest('[data-vd-group]')), // 通常要素
			...this.form.querySelectorAll('[data-vd-group]'), // data-vd-group で囲まれた要素は親タグが代表
		];
		target_elements.forEach(element=>{
			const name = element.getAttribute('name')
				? element.name
				: element.getAttribute('data-vd-group')
			;
			if(this.form.querySelector(`[data-vd-error="${name}"]`)) return;
			const error_element = document.createElement('div');
			error_element.setAttribute('data-vd-error', name);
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
			element.addEventListener('input', event=>{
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
			});
		});

		// 個別要素にバリデーション登録
		if('no'!==this.partial) {
			this.form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>{
				element.addEventListener(
					(
						(
							'file'===element.type ||
							'SELECT'===element.tagName ||
							['checkbox', 'radio'].includes(element.type)
						)
							? 'change' // 選択系は change で発火
							: 'blur'   // それ以外は blur で発火
						),
					event=>{
						const group_name = this.grouped_at(event.target);
						setTimeout(async ()=>{
							// グループに所属している場合、フォーカス移動先と同じグループなら何も処理せず戻る
							if(group_name && group_name===this.grouped_at(this.form.querySelector('[name]:focus'))) return;

							// stateをすべてクリアしバリデート中のみにする
							this.state_clear(event.target.name);
							this.state_on('valid', event.target.name);

							// バリデーション実行
							await this.validation(event.target);

							// 表示を反映する対象要素名をまとめる
							const targets = [];
							if(group_name) {
								if(!targets.includes(group_name)) targets.push(group_name);
							} else {
								if(!targets.includes(event.target.name)) targets.push(event.target.name);
							}

							// エラー反映
							this.update_errors(targets);

							// ステートクラス反映
							this.update_states(targets);

							// stateを反映する
							this.state_off('valid', event.target.name);
						}, 0); // 次回のタイミングで実行しないと、最新フォーカスが正しく取れないので。
					}
				);
			});
		}

		// 全体送信(submit)イベントにバリデーション登録
		this.form.addEventListener('submit', async event=>{

			// 標準イベント無効
			event.preventDefault();
			event.stopPropagation();

			// 要素ごとのバリデーションが実行中のものがあれば何もしない
			if(Array.from(this.form.querySelectorAll('[name]:not([type=hidden])')).some(element=>element.is_validing)) return;

			// 該当フォームの state をすべてクリアしバリデート中のみにする
			this.state_clear();
			this.state_on('valid');

			// バリデーション実行
			const result = await this.validation(event.target);
			if(VALIDY_CRITICAL) return;

			// 表示を反映する対象要素をまとめる（全要素）
			const targets = [];
			this.form.querySelectorAll('[name]:not([type=hidden])').forEach(element=>{
				const group_name = this.grouped_at(element);
				if(group_name) {
					if(!targets.includes(group_name)) targets.push(group_name);
				} else {
					if(!targets.includes(element.name)) targets.push(element.name);
				}
			});
			this.form.querySelectorAll('[data-vd-error]').forEach(element=>{
				const error_name = element.getAttribute('data-vd-error');
				if(!targets.includes(error_name)) targets.push(error_name);
			});

			// エラー反映
			this.update_errors(targets, true);

			// ステートクラス反映
			this.update_states(targets, result);

			// 該当フォームのバリデート中ステートの解除
			this.state_off('valid');

			// 問題なければフォーム送信
			if(result && !VALIDY_CRITICAL && !event.no_submit) {
				this.form.submit();
			}
		});

		// フォーム自体に validation() を実装。手動で送信無し全体バリデーションを行うためのもの
		// 例）document.querySelector('#form').validation();
		this.form.validation = ()=>{
			const event = new Event('submit');
			event.no_submit = true;
			this.form.dispatchEvent(event);
		};

		// フォームの reset() メソッドを書き換え、完全リセットに。
		// 例）document.querySelector('#form').reset();
		this.form.addEventListener('reset', event=>{
			event.preventDefault();
			event.stopPropagation();
			this.state_clear();
			document.querySelectorAll('[data-vd-error]').forEach(element=>element.innerHTML='');
		});
	}

	// バリデーション実行
	async validation(target) {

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

		// // 空ブラケットの要素があればまとめておく（'~[]'は配列として扱うため）
		// let empty_brackets = [];
		// this.form.querySelectorAll('[name$="[]"]').forEach(element=>{
		// 	const no_empty_bracket_name = element.name.replace(/\[\]$/, '');
		// 	if(!empty_brackets.includes(no_empty_bracket_name)) empty_brackets.push(no_empty_bracket_name);
		// });

		// ファイル要素があればまとめておく
		let files = {};
		this.form.querySelectorAll('[data-vd-filedata]').forEach(element=>{
			files[element.name.replace(/\[\]$/, '')] = JSON.parse(element.getAttribute('data-vd-filedata'));
		});

		// まとめたデータは hidden にセットしておく（確認画面とか通っても維持するよう）
		let vd_additions = this.form.querySelector('[name="_vd_additions"]');
		if(!vd_additions) {
			vd_additions = document.createElement('input');
			vd_additions.type = 'hidden';
			vd_additions.name = '_vd_additions';
			this.form.appendChild(vd_additions);
		}
		// vd_additions.value = JSON.stringify({ groups, empty_brackets, files});
		vd_additions.value = JSON.stringify({ groups, files});

		// 送信データ用意
		const body = new FormData();
		body.append('mode', 'ajax-validate');
		body.append('encoded_formdata', this.encoded_formdata());

		// Hook 'beforeFetch': バリデーション前
		this.hook_run('beforeFetch', body);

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
			this.hook_run('fetched', return_data);

			this.errors = return_data.errors;
			this.rawdata = return_data.rawdata;
			this.formdata = JSON.parse(return_data.formdata_json);
			this.changed = return_data.changed;

			// 結果値の検証
			result = target.name
				? !this.errors[target.name] // 個別のとき
				: !Object.keys(this.errors).length // 全体のとき
			;

			// Hook 'beforeUpdate': 結果値のフォーム反映前
			this.hook_run('beforeUpdate', return_data);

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
						case 'file':
							// TODO:まだ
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

					
					
					// if(name in this.rawdata) {
					// 	;
					// }
					// // name+'[' から始まるデータが this.rawdataにあるか
					// else if(Object.keys(this.rawdata).find(key=>key.startsWith(name+'['))) {
					// 	;
					// }
					
					// const target = this.form.querySelector(`[name="${name}"], [name^="${name}["`);
					// if(target) {

					// 	const is_empty_bracket = !!target.name.match(/\[\]$/);
					// 	const value = this.rawdata[name];
					// 	const values = this.formdata[name];

					// 	// 要素のタイプによって処理を切り分け
					// 	switch (target.type) {
					// 		case 'file':
					// 			break;
					// 		case 'radio':
					// 			this.form.querySelectorAll(`[name="${name}"]`).forEach(element => {
					// 				element.checked = value===element.value;
					// 			});
					// 			break;
					// 		case 'checkbox':
					// 			if(is_empty_bracket) {
					// 				// [] の場合は配列として処理
					// 				this.form.querySelectorAll(`[name="${name}[]"]`).forEach(element => {
					// 					element.checked = values.includes(element.value);
					// 				});
					// 			} else {
					// 				// [] でない場合は単一値として処理（rawdataの生nameを使って個々の値で checked してく）
					// 				this.form.querySelectorAll(`[name^="${name}["]`).forEach(element => {
					// 					element.checked = this.rawdata[element.name]===element.value;
					// 				});
					// 			}
					// 			break;
					// 		case 'select-multiple':
					// 			if(is_empty_bracket) {
					// 				// [] の場合は配列として処理
					// 				this.form.querySelectorAll(`[name="${name}[]"]`).forEach(element => {
					// 					element.selected = values.includes(element.value);
					// 				});
					// 			} else {
					// 				// [] でない場合は単一値として処理（rawdataの生nameを使って個々の値で selected してく）
					// 				this.form.querySelectorAll(`[name^="${name}["]`).forEach(element => {
					// 					element.selected = this.rawdata[element.name]===element.value;
					// 				});
					// 			}
					// 			break;
					// 		default:
					// 			// その他要素は value セットするのみ
					// 			if(is_empty_bracket) {
					// 				// [] の場合は配列として処理（[0]～割り当てる）
					// 				this.form.querySelectorAll(`[name="${name}[]"]`).forEach((element, index) => {
					// 					element.value = values[index]
					// 				});
					// 			} else {
					// 				// [] でない場合は単一値として処理
					// 				target.value = value
					// 			}
					// 		}
					// 	target.dispatchEvent(new Event('input')); // リアクティブシステム等に変更を通知
					// }
				});
			}

			// アイテムごとの処理中スイッチを無効に
			target.is_validing = false;

			// Hook 'beforeUpdate': 結果値のフォーム反映後
			this.hook_run('updated', return_data);

		} catch(error) {
			// Hook 'error': バリデーションエラー
			this.hook_run('error', this.formdata, error);
			console.warn(error);
			VALIDY_CRITICAL = true;
		} finally {
			return result;
		}
	}

	// エラー反映
	update_errors(targets, scroll=false) {

		// テンプレ等用意
		const template = this.error_template || VALIDY_ERROR_TEMPLATE;
		const clear_errors = name=>this.form.querySelectorAll(`[data-vd-error="${name}"]`).forEach(el=>el.innerHTML='');
		const show_error = (name, error)=>this.form.querySelectorAll(`[data-vd-error="${name}"]`).forEach(el=>el.innerHTML=template.replace(/\{ERROR\}/g, error));

		// エラー表示の反映
		targets.forEach(name=>{
			const name_empty_bracket = this.remove_brackets(name)+'[]';
			const name_no_bracket = this.remove_brackets(name);
			let done = false;
			// name そのまま（例：data[XXX][999]
			if(this.errors[name]) {
				show_error(name, this.errors[name])
				done = true;
			}
			if(done) return;
			// name 空ブラケットに（例：data[]
			if(this.errors[name_empty_bracket]) {
				show_error(name, this.errors[name_empty_bracket])
				done = true;
			}
			if(done) return;
			// name ブラケット外し（例：data
			if(this.errors[name_no_bracket]) {
				show_error(name, this.errors[name_no_bracket])
				done = true;
			}
			if(!done) clear_errors(name);
		});

		// 最初のエラー要素までスクロール（但し全体submitのときのみ）
		if(scroll) {
			const error_elements = Array.from(this.form.querySelectorAll('[data-vd-error]')).filter(element=>element.textContent.trim()!=='');
			if(error_elements.length) {
				const first_visible_error_element = error_elements.reduce((prev, curr) => {
					return prev.getBoundingClientRect().top < curr.getBoundingClientRect().top ? prev : curr;
				});
				first_visible_error_element.scrollIntoView({
					behavior: 'smooth',
					block: 'center',
				});
			}
		}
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

	// フォームデータを application/x-www-form-urlencoded データ形式に変換
	encoded_formdata() {
		const formdata = new FormData(this.form);
		const params = new URLSearchParams();
		formdata.forEach((value, key) => {
			params.append(key, value);
		});
		return params.toString();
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

	// 文字列からブラケット以降を削除する
	remove_brackets(str) {
		return str.replace(/\[.*\]$/, '');
	}
}
