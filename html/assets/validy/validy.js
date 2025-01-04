
const VALIDY_ERROR_TEMPLATE = '<div class="error" aria-live="{ERROR}">{ERROR}</div>';
const VALIDY_ERROR_PARENT_TAG = 'DIV,TD,DD';

window.addEventListener('DOMContentLoaded', () => {
	// フォーム毎にValidyインスタンスを作成・セットアップ
	document.querySelectorAll('[data-validy]').forEach(form => {
		const validy = new Validy(form);
		validy.setup();
	});
	// 戻るボタンがあればクリック定義
	document.querySelectorAll('[data-validy-back]').forEach(element => {
		element.addEventListener('click', event => {
			event.preventDefault();
			event.stopPropagation();
			const target_form = find_closest_parent(element, 'FORM');
			target_form.setAttribute('action', element.getAttribute('data-validy-back'));
			target_form.submit();
		});
	});
});

// 親要素が <dd><td><div> のどれかになるまで辿る関数
function find_closest_parent(element, tags=VALIDY_ERROR_PARENT_TAG) {
	while (element && !tags.toUpperCase().split(/\W+/).includes(element.tagName)) {
		element = element.parentElement;
	}
	return element;
}

// Validyクラス
class Validy {

	// コンストラクタ
	constructor(form) {
		this.form = form;
		this.validator_url = form.getAttribute('data-validy');
		this.is_processing = false;
	}

	// フォームのセットアップ
	setup() {

		// エラータグの用意（手動で用意されているものはそれ使う）
		this.form.querySelectorAll('[name]:not([type=hidden])').forEach(element => {
			if(element.getAttribute('data-validy-set')) return;
			const name = element.getAttribute('name');
			if(!this.form.querySelector(`[data-validy-error="${name}"]`)) {
				const error_element = document.createElement('div');
				error_element.setAttribute('data-validy-error', name);
				const parent = find_closest_parent(element, this.form.getAttribute('data-validy-parent-block-tag') || VALIDY_ERROR_PARENT_TAG);
				if(parent) {
					parent.appendChild(error_element);
				} else {
					console.error('validy PHP: Not found parent block tag for error message. ' + (this.form.getAttribute('data-validy-parent-block-tag') || VALIDY_ERROR_PARENT_TAG));
				}
			}
		});

		// 全体送信の処理
		this.form.addEventListener('submit', event => {
			// 下準備
			this.hook_run('before'); // hook
			event.preventDefault();
			event.stopPropagation();
			if (this.is_processing) return;
			this.is_processing = true;
			const data = { formdata: this.formdata() };
			this.hook_run('validate', data); // hook
			// バリデーションPHPに送信
			fetch(this.validator_url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data),
			})
				.then(response => response.json())
				.then(data => {
					this.is_processing = false;
					this.hook_run('validated', data); // hook
					this.result_proc(data);
					// エラーなければフォームsubmit実行
					if(!Object.keys(data.errors).length) this.form.submit();
				})
				.catch(error => {
					this.hook_run('error', data, error); // hook
				})
				.finally(() => {
					this.is_processing = false;
					this.hook_run('after', data); // hook
				});
			;
		});

		// 個別要素バリデーションの処理
		if('no'!==this.form.getAttribute('data-validy-partial')) {
			this.form.querySelectorAll('[name]').forEach(element => {
				// data-validy-set がある、または他の要素から data-validy-set に指定されている場合は blur で発動
				if(element.getAttribute('data-validy-set') || this.form.querySelectorAll(`[data-validy-set="${element.name}"]`).length) {
					element.addEventListener('blur', event=>this.partial_validate(event));
				}
				// それ以外は change 及び blur で発動
				else {
					element.addEventListener('change', event=>this.partial_validate(event));
					// element.addEventListener('blur', event=>this.partial_validate(event));
				}
			});
		}

		this.hook_run('loaded'); // hook
	}

	// 個別バリデーション実行関数
	partial_validate(event) {
		const element = event.target;
		const name = element.name;
		const set = element.getAttribute('data-validy-set');
		element.is_processing = true;
		this.hook_run('before'); // hook
		setTimeout(() => {
			// 同じ name|set 名を持つ要素（または data-validy-set に指定されている要素）にフォーカスが移った場合はまだグループ内での移動なので発動しない。
			if (Array.from(this.form.querySelectorAll(`
				[name="${name}"]:focus,
				[name="${set}"]:focus,
				[data-validy-set="${name}"]:focus,
				[data-validy-set="${set}"]:focus
			`)).filter(el => el !== element).length) { // 自分は除外
				element.is_processing = false;
				return;
			}
			// バリデーションPHPに送信
			const data = {
				formdata: this.formdata(),
				name,
				set,
			};
			this.hook_run('validate', data); // hook
			fetch(this.validator_url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data),
			})
				.then(response => response.json())
				.then(data => {
					element.is_processing = false;
					this.hook_run('validated', data); // hook
					this.result_proc(data);
				})
				.catch(error => {
					this.hook_run('error', data, error); // hook
				})
				.finally(() => {
					element.is_processing = false;
					this.hook_run('after', data); // hook
				});
			;
		}, 0);
	}

	// PHPからのバリデーション結果を処理する関数
	result_proc(data) {
		// 致命的エラーがあればコンソールに出力
		if(data.fatal) console.error('validy PHP: ',data.fatal);

		// 値が変わっていれば更新
		// TODO:

		// エラー表示一旦消す
		if(data.name) {
			// 個別要素のとき
			const error_element = this.form.querySelector(`[data-validy-error="${data.name}"]`);
			if(error_element) error_element.innerHTML = '';
			// さらに data-validy-set がある場合はセットのエラーも消す
			const element = this.form.querySelector(`[name="${data.name}"]`);
			const set = element.getAttribute('data-validy-set');
			if(set) {
				const error_element = this.form.querySelector(`[data-validy-error="${set}"]`);
				if(error_element) error_element.innerHTML = '';
			}
		} else {
			// 全体の場合はすべて消す
			this.form.querySelectorAll('[data-validy-error]').forEach(error_element => {
				error_element.innerHTML = '';
			});
		}

		// エラー表示
		if(data.errors && Object.keys(data.errors).length) {

			// エラーテンプレート用意
			const error_template = this.form.getAttribute('data-validy-error-template') || VALIDY_ERROR_TEMPLATE;

			// エラー表示更新
			let first_error_element = null;
			Object.entries(data.errors).forEach(([key, value]) => {
				const error_element = this.form.querySelector(`[data-validy-error="${key}"]`);
				if(error_element) {
					error_element.innerHTML = error_template.replace(/\{ERROR\}/g, value);
					if(!first_error_element) first_error_element = error_element;
				} else {
					// なければ data-validy-set してる要素の方でエラー出力
					const element = this.form.querySelector(`[name="${key}"]`);
					if(element) {
						const set = element.getAttribute('data-validy-set');
						if(set) {
							const error_element = this.form.querySelector(`[data-validy-error="${set}"]`);
							if(error_element) {
								error_element.innerHTML = error_template.replace(/\{ERROR\}/g, value);
								if(!first_error_element) first_error_element = error_element;
							}
						}
					}
				}
			});

			// 最初のエラー要素までスクロール
			if(first_error_element) {
				window.scroll({
					top: (first_error_element.getBoundingClientRect().top + window.scrollY) - (window.innerHeight / 2),
					behavior: 'smooth' 
				})
			}
		}
	}

	// フォームデータをキーバリュー型にして返す
	formdata() {
		return Array.from(new FormData(this.form)).reduce((obj, [key, value]) => { obj[key] = value; return obj; }, {});
	}

	// フック関数定義
	hook_run(hook, data, option) {
		const func = this.form.getAttribute(`data-validy-hook-${hook}`);
		if(func) {
			const result = eval(`(${func})`)(data);
			if(result) data = result;
		}
		if('error'===hook) console.error('validy PHP: ', option, data);
		return data;
	};

	// // 入力画面へ戻る関数
	// back(to_url) {
	// 	// TODO: ここから
	// 	console.log('validy_back !!', to_url);
	// }

}
