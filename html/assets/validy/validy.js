
const VALIDY_ERROR_TEMPLATE = '<div class="error" aria-live="{ERROR}">{ERROR}</div>';
const VALIDY_ERROR_PARENT_TAG = 'DIV,TD,DD';
const VALIDY_WAIT_INTERVAL = 100; // 画像の情報読み込みで完了したかチェックする間隔
let VALIDY_CRITICAL = false;

window.addEventListener('DOMContentLoaded', () => {
	// フォーム毎にValidyインスタンスを作成・セットアップ
	document.querySelectorAll('[data-validy]').forEach(form => {

		// 初期化開始
		const validy = new Validy(form);
		validy.state_class_on(validy.classes.init);

		// セットアップ
		validy.setup();

		// 初期化終了
		validy.state_class_off(validy.classes.init);

		validy.hook_run('ready'); // hook
	});
});

// Validyクラス
class Validy {

	// コンストラクタ
	constructor(form) {
		this.form                   = form;
		this.errors                 = {}; // バリデーション戻りのエラー
		this.values                 = {}; // フォームの現在の値やバリデーション戻りの値を格納（キーはフラット文字列）
		this.validator_url          = form.getAttribute('data-validy');
		this.partial                = form.getAttribute('data-validy-partial');
		this.error_template         = form.getAttribute('data-validy-error-template');
		this.error_parent_block_tag = form.getAttribute('data-validy-error-parent-tag');
		this.with_image_size        = form.hasAttribute('data-validy-with-image-size');
		this.hooks = {
			ready:     form.getAttribute('data-validy-hook-ready'),
			before:    form.getAttribute('data-validy-hook-before'),
			validate:  form.getAttribute('data-validy-hook-validate'),
			validated: form.getAttribute('data-validy-hook-validated'),
			error:     form.getAttribute('data-validy-hook-error'),
			after:     form.getAttribute('data-validy-hook-after'),
		};
		this.classes = {
			init:  form.getAttribute('data-validy-class-init')  || 'vd-init',
			valid: form.getAttribute('data-validy-class-valid') || 'vd-valid',
			focus: form.getAttribute('data-validy-class-focus') || 'vd-focus',
			ok:    form.getAttribute('data-validy-class-ok')    || 'vd-ok',
			ng:    form.getAttribute('data-validy-class-ng')    || 'vd-ng',
		};
		// this.is_submiting = false;
	}

	// フォームのセットアップ
	setup() {

		// エラータグの自動用意（手動で用意されているものはそれ使う）
		const target_elements = [
			...[...this.form.querySelectorAll('[name]:not([type=hidden]')].filter(el=>!el.closest('[data-validy-group]')), // 通常要素
			...this.form.querySelectorAll('[data-validy-group]'), // data-validy-group で囲まれた要素は親タグが代表
		];
		target_elements.forEach(element=>{
			const name = element.getAttribute('name')
				? element.name
				: element.getAttribute('data-validy-group')
			;
			if(this.form.querySelector(`[data-validy-error="${name}"]`)) return;
			const error_element = document.createElement('div');
			error_element.setAttribute('data-validy-error', name);
			const parent = this.closest_parent(element, this.error_parent_block_tag);
			if(parent) {
				parent.appendChild(error_element);
			} else {
				element.insertAdjacentElement('afterend', error_element); // なければその要素のすぐ次に追加
			}
		});

		// ファイル要素の場合、付加情報を data-validy-options 属性に自動セットするように
		this.form.querySelectorAll('[type=file]').forEach(element=>{
			element.addEventListener('change', event=>{
				const options = JSON.parse(element.getAttribute('data-validy-options')||'{}');
				options.files = [];
				let completed = 0;
				Array.from(element.files).forEach(file=>{
					element.setAttribute('data-validy-reading', '');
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
					options.files.push(fileinfo);
				});
				const wait_func = ()=>{
					if(completed!==element.files.length) return setTimeout(()=>{
						wait_func();
					},VALIDY_WAIT_INTERVAL);
					element.removeAttribute('data-validy-reading');
					element.setAttribute('data-validy-options', JSON.stringify(options));
				};
				wait_func();
			});
		});

		// 個別要素にバリデーション登録
		if('no'!==this.partial) {
			this.form.querySelectorAll('[name]:not([type=hidden])').forEach(element => {
				// data-validy-group がある、または他の要素から data-validy-group に指定されている場合は blur で発動
				if(element.getAttribute('data-validy-group') || this.form.querySelectorAll(`[data-validy-group="${element.name}"]`).length) {
					element.addEventListener('blur', event=>{this.validation(event)});
				}
				// それ以外は change 及び blur で発動
				else {
					element.addEventListener('change', event=>{this.validation(event)});
					if(
						'text'===element.type ||
						'textarea'===element.type
					) element.addEventListener('blur', event=>{this.validation(event)}); // テキスト系は blur でも発動
				}
			});
		}

		// <form> submit イベントにバリデーション登録
		// ※全体送信はちょっと前後処理追加
		this.form.addEventListener('submit', async event=>{

			// 標準イベント無効
			event.preventDefault();
			event.stopPropagation();

			// 要素ごとのバリデーションが実行中のものがあれば何もしない
			if(Array.from(this.form.querySelectorAll('[name]:not([type=hidden])')).some(element=>element.is_validing)) return;

			// バリデーション実行
			await this.validation(event);

			// 問題なければフォーム送信
			if((!Object.keys(this.errors||{}).length) && !VALIDY_CRITICAL) {
				this.form.submit();
			}
		});

		
		
		// // 全体送信の処理
		// this.form.addEventListener('submit', event => {

		// 	console.log('全体submit');

		// 	this.state_class_on(this.classes.valid); // form に vd-valid クラス追加

			// // 下準備
			// this.hook_run('before'); // hook
			// event.preventDefault();
			// event.stopPropagation();
			// if (this.is_processing) return;
			// this.is_processing = true;
			// // const data = { formdata: this.formdata() };
			// // const data = { formdata: this.formdata_struct() };
			// const body = (new FormData(this.form));
			// body.append('mode', 'validate');
			// this.hook_run('validate', body); // hook
			// // バリデーションPHPに送信
			// fetch(this.validator_url, {
			// 	method: 'POST',
			// 	body,
			// })
			// 	.then(response => response.json())
			// 	.then(data => {
			// 		this.is_processing = false;
			// 		this.hook_run('validated', data); // hook
			// 		this.result_proc(data);
			// 		if(!data.formdata) throw new Error('PHPが正しく反応していない、またはルールファイルに異常があります。');
			// 		// エラーなければフォームsubmit実行
			// 		if(!Object.keys(data.errors).length) this.form.submit();
			// 	})
			// 	.catch(error => {
			// 		this.hook_run('error', data, error); // hook
			// 	})
			// 	.finally(() => {
			// 		this.is_processing = false;
			// 		this.hook_run('after', data); // hook
			// 		this.state_class_off(this.classes.valid); // form に vd-valid クラス追加
			// 	});
			// ;
		// });

		// // 個別要素バリデーションの処理
		// if('no'!==this.partial) {
		// 	this.form.querySelectorAll('[name]').forEach(element => {
		// 		// data-validy-set がある、または他の要素から data-validy-set に指定されている場合は blur で発動
		// 		if(element.getAttribute('data-validy-set') || this.form.querySelectorAll(`[data-validy-set="${element.name}"]`).length) {
		// 			element.addEventListener('blur', event=>this.partial_validate(event));
		// 		}
		// 		// それ以外は change 及び blur で発動
		// 		else {
		// 			element.addEventListener('change', event=>this.partial_validate(event));
		// 			element.addEventListener('blur', event=>this.partial_validate(event));
		// 		}
		// 	});
		// }

		// 戻るボタンがあればクリック定義
		this.form.querySelectorAll('[data-validy-back]').forEach(element => {
			element.addEventListener('click', event => {
				event.preventDefault();
				event.stopPropagation();
				this.form.setAttribute('action', element.getAttribute('data-validy-back'));
				this.form.submit();
			});
		});
	}

	// バリデーション実行
	async validation(event) {

		// アイテムが処理中なら無視（要素ごとのスイッチ）
		if(event.target.is_validing) return;
		event.target.is_validing = true;

		// group があればまとめて hidden で用意
		const groups = {};
		this.form.querySelectorAll('[data-validy-group]').forEach(element=>{
			const group_name = element.getAttribute('data-validy-group');
			if (element.children.length) {
				if(!groups[group_name]) groups[group_name] = [];
				element.querySelectorAll('[name]').forEach(child => groups[group_name].push(child.name));
			} else {
				groups[group_name] = [element.name];
			}
		});
		if(Object.keys(groups).length) {
			let groups_element = this.form.querySelector('[name=_vd_groups]');
			if(!groups_element) {
				groups_element = document.createElement('input');
				groups_element.type = 'hidden';
				groups_element.name = '_vd_groups';
				this.form.appendChild(groups_element);
			}
			groups_element.value = JSON.stringify(groups);
		}

		// data-validy-reading がなくなるまで待ち
		await new Promise(resolve=>{
			const wait_func = ()=>{
				if(this.form.querySelector('[data-validy-reading]')) return setTimeout(()=>{
					wait_func();
				},VALIDY_WAIT_INTERVAL);
				resolve();
			};
			wait_func();
		});

		// オプション要素があればまとめて _vd_options にまとめて hidden に用意
		const options = {};
		this.form.querySelectorAll('[data-validy-options]').forEach(element=>{
			options[element.getAttribute('name')] = JSON.parse(element.getAttribute('data-validy-options'));
		});
		if(Object.keys(options).length) {
			let options_element = this.form.querySelector('[name=_vd_options]');
			if(!options_element) {
				options_element = document.createElement('input');
				options_element.type = 'hidden';
				options_element.name = '_vd_options';
				this.form.appendChild(options_element);
			}
			options_element.value = JSON.stringify(options);
		}

		// 送信データ用意
		const body = new FormData();
		body.append('mode', 'ajax-validate');
		body.append('encoded_formdata', this.encoded_formdata());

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
				return false;
			}
			// this.hook_run('validated', return_data); // hook
			this.errors = this.restore_array_brackets(return_data.errors);
			this.rawdata = this.restore_array_brackets(return_data.rawdata);
			this.changed = this.restore_array_brackets(return_data.changed);

			// 入力値の反映
			if(this.changed.length) {
				this.changed.forEach(name=>{
					const value = this.rawdata[name];
					// const target = this.form.querySelector(`[name="${name}"],[name="${name}[]"]`);
					const target = this.form.querySelector(`[name="${name}"]`);
					if (target) {
						switch (target.type) {
							case 'file':
								break;
							case 'radio':
								this.form.querySelector(`input[name="${name}"][value="${value}"]`).checked = true;
								break;
							case 'checkbox':
								if (Array.isArray(value)) {
									// this.form.querySelectorAll(`input[name="${name}"],input[name="${name}[]"]`).forEach(element => element.checked = value.includes(element.value));
									this.form.querySelectorAll(`input[name="${name}"]`).forEach(element => element.checked = value.includes(element.value));
								}
								break;
							case 'select-multiple':
								if (Array.isArray(value)) {
									// this.form.querySelectorAll(`select[name="${name}"] option,select[name="${name}[]"] option`).forEach(element => element.selected = value.includes(element.value));
									this.form.querySelectorAll(`select[name="${name}"] option`).forEach(element => element.selected = value.includes(element.value));
								}
								break;
							default:
								target.value = value;
						}
						target.dispatchEvent(new Event('input')); // リアクティブシステム等に変更を通知
					}
				});
			}

			// エラー表示の反映
			const template = this.error_template || VALIDY_ERROR_TEMPLATE;
			const clear_errors = name=>this.form.querySelectorAll(`[data-validy-error="${name}"]`).forEach(el => el.innerHTML = '');
			const show_error = (name, error)=>this.form.querySelectorAll(`[data-validy-error="${name}"]`).forEach(el => el.innerHTML = template.replace(/\{ERROR\}/g, error));
			if ('submit'===event.type) {
				Object.keys(this.errors).forEach(clear_errors);
				Object.entries(this.errors).forEach(([key, value]) => show_error(key, value));
			} else {
				const error_name = this.grouped_at(event.target) || event.target.name;
				clear_errors(error_name);
				if(this.errors[error_name]) show_error(error_name, this.errors[error_name]);
			}

			// 最初のエラー要素までスクロール（但し全体submitのときのみ）
			if ('submit'===event.type) {
				const error_elements = Array.from(this.form.querySelectorAll('[data-validy-error]')).filter(element=>element.textContent.trim()!=='');
				const first_visible_error_element = error_elements.reduce((prev, curr) => {
					return prev.getBoundingClientRect().top < curr.getBoundingClientRect().top ? prev : curr;
				});
				first_visible_error_element.scrollIntoView({
					behavior: 'smooth',
					block: 'center',
				});
			}

			// アイテムごとの処理中スイッチを無効に
			event.target.is_validing = false;

			// this.hook_run('after', vd_data); // hook
			// this.state_class_off(this.classes.valid); // form から vd-valid クラス除去

		} catch(error) {
			this.hook_run('error', this.formdata, error); // hook
			console.warn(error);
			VALIDY_CRITICAL = true;
		}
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

	// クラス状態の切り替え
	state_class_on(class_name, name) {
		// 個別要素の場合
		if(name) {
			const state_element = this.form.querySelector(`[data-validy-state-class="${name}"]`);
			// data-validy-state-class があればそちらにセット
			if(state_element) {
				state_element.classList.add(class_name);
			}
			// data-validy-state-class がなければ name の要素にセット
			else {
				const element = this.form.querySelector(`[name="${name}"]`);
				if(element) element.classList.add(class_name);
			}
		}
		// form対象
		else {
			this.form.classList.add(class_name);
		}
	}
	state_class_off(class_name, name, with_form=false) {
		// 個別要素の場合
		if(name) {
			const state_element = this.form.querySelector(`[data-validy-state-class="${name}"]`);
			// data-validy-state-class があればそちらにセット
			if(state_element) {
				state_element.classList.remove(class_name);
			}
			// data-validy-state-class がなければ name の要素にセット
			else {
				const element = this.form.querySelector(`[name="${name}"]`);
				if(element) element.classList.remove(class_name);
			}
		}
		// form対象
		else {
			this.form.classList.remove(class_name);
		}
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
	grouped_at(element) {
		while (element && !element.hasAttribute('data-validy-group')) {
			element = element.parentElement;
		}
		if(element && element.hasAttribute('data-validy-group')) return element.getAttribute('data-validy-group');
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
}
