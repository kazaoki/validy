
const DEFAULT_ERROR_TEMPLATE = '<div class="error" aria-live="{ERROR}">{ERROR}</div>';
const DEFAULT_PARENT_BLOCK_TAG = 'DIV,TD,DD';

window.addEventListener('DOMContentLoaded', () => {

	document.querySelectorAll('[data-validon]').forEach(form => {

		// フォームごとの初期設定
		form.validator_url = form.getAttribute('data-validon');
		form.is_processing = false;

		// フック関数定義
		form.hook_run = (hook, data, option)=>{
			const func = form.getAttribute(`data-validon-hook-${hook}`);
			if(func) {
				const result = eval(`(${func})`)(data);
				if(result) data = result;
			}
			if('error'===hook) console.error('Validon PHP: ', option, data);
			return data;
		};

		// エラータグの用意（手動で用意されているものはそれ使う）
		form.querySelectorAll('[name]').forEach(element => {
			const name = element.getAttribute('data-validon-group') || element.getAttribute('name');
			if(!form.querySelector(`[data-validon-error="${name}"]`)) {
				const error_element = document.createElement('div');
				error_element.setAttribute('data-validon-error', name);
				const parent = findClosestBlockTag(element, form.getAttribute('data-validon-parent-block-tag') || DEFAULT_PARENT_BLOCK_TAG);
				if(parent) {
					parent.appendChild(error_element);
				} else {
					console.error('Validon PHP: Not found parent block tag for error message. ' + (form.getAttribute('data-validon-parent-block-tag') || DEFAULT_PARENT_BLOCK_TAG));
				}
			}
		});

		// 全体送信の処理(submit)
		form.addEventListener('submit', event => {

			// フック関数実行：before
			form.hook_run('before');

			event.preventDefault();
			event.stopPropagation();
			if (form.is_processing) return;
			form.is_processing = true;
			const formdata = Array.from(new FormData(form)).reduce((obj, [key, value]) => { obj[key] = value; return obj; }, {});
			const data = { formdata };

			// フック関数実行：validate
			form.hook_run('validate', data);

			// バリデーションPHPに送信
			fetch(form.validator_url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data),
			})
				.then(response => response.json())
				.then(data_result => {

					// フック関数実行：validate
					form.hook_run('validated', data_result);

					form.is_processing = false;
					result_proc(data_result, form);
				})
				.catch(error => {

					// フック関数実行：error
					form.hook_run('error', data, error);
				})
				.finally(() => {

					form.is_processing = false;

					// フック関数実行：after
					form.hook_run('after', data);
				});
			;
		});

		// 個別要素バリデーションの処理(partial)
		if('no'!==form.getAttribute('data-validon-partial')) {
			form.querySelectorAll('[name]').forEach(element => {
				if(element.getAttribute('data-validon-group')) {
					// data-validon-group が設定されているか
					const group = element.getAttribute('data-validon-group');
					if(Array.from(form.querySelectorAll(`[data-validon-group="${group}"]`)).filter(el=>el!==element).length) {
						// 他に data-validon-group を持つ要素がある場合は blur で発動
						element.addEventListener('blur', event=>valid_func(event, form));
					}
				} else {
					// data-validon-group が設定されていない場合は change または blur で発動
					element.addEventListener('change', event=>valid_func(event, form));
					element.addEventListener('blur', event=>valid_func(event, form));
				}
			});
		}

		// フック関数実行：loaded
		form.hook_run('loaded');
	});

	// 個別バリデーション実行関数用意
	function valid_func (event, form) {
		const element = event.target;
		const group = element.getAttribute('data-validon-group') || '';
		const name = element.getAttribute('name');

		setTimeout(() => {
			
			// 他に同じ group 名を持つ要素にフォーカスが移った場合は発動しない。
			if(Array.from(form.querySelectorAll(`[data-validon-group="${group}"]:focus`)).filter(el => el !== element).length) return;

			// バリデーションPHPに送信
			const formdata = Array.from(new FormData(form)).reduce((obj, [key, value]) => { obj[key] = value; return obj; }, {});
			const data = {
				formdata,
				name,
				group,
			};
			fetch(form.validator_url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data),
			})
				.then(response => response.json())
				.then(data => result_proc(data, form))
			;
		}, 0);
	};

	// PHPからのバリデーション結果を処理する関数
	function result_proc(data, form)
	{
		// 致命的エラーがあればコンソールに出力
		if(data.fatal) console.error('Validon PHP: ',data.fatal);

		// 値が変わっていれば更新
		// TODO:

		// エラー表示一旦消す
		if(data.group || data.name) {
			const key = data.group || data.name;
			error_element = form.querySelector(`[data-validon-error="${key}"]`);
			if(error_element) error_element.innerHTML = '';
		} else {
			form.querySelectorAll('[data-validon-error]').forEach(error_element => {
				error_element.innerHTML = '';
			});
		}

		// エラー表示
		if(data.errors && Object.keys(data.errors).length) {

			// エラーテンプレート用意
			const error_template = form.getAttribute('data-validon-error-template') || DEFAULT_ERROR_TEMPLATE;

			// エラー表示更新
			Object.entries(data.errors).forEach(([key, value]) => {
				const error_element = form.querySelector(`[data-validon-error="${key}"]`);
				if(error_element) {
					error_element.innerHTML = error_template.replace(/\{ERROR\}/g, value);
				}
			});
		}

		console.log(data);
	}

	// 親要素が <dd><td><div> のどれかになるまで辿る関数
	function findClosestBlockTag(element, tags=DEFAULT_PARENT_BLOCK_TAG) {
		while (element && !tags.split(/\W+/).includes(element.tagName)) {
			element = element.parentElement;
		}
		return element;
	}

	// フック関数実行
	function hook_run(hook, form, data) {
		const func = form.getAttribute(`data-validon-hook-${hook}`);
		if (func) {
			const dynamicFunction = eval(`(${func})`);
			dynamicFunction({form, data});
		}
	}
	
});
