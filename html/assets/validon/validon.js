
window.addEventListener('DOMContentLoaded', () => {

	// console.log('!!!!!!!!!!!');

	document.querySelectorAll('[data-validon]').forEach(form => {

		// console.log(form);

		// フォームごとの初期設定
		form.validator_url = form.getAttribute('data-validon');
		form.rule = (new URLSearchParams(form.validator_url.split('?')[1])).get('rule');
		form.is_processing = false;

		// formdata; // バリデータに送信するときに最新のをセットする
		// formdata_original; // バリデータから返ってくる改変前のデータ
		// targets;
		// errors;

		// 全体送信の処理(submit)
		form.addEventListener('submit', e => {
			e.preventDefault();
			e.stopPropagation();
			if (form.is_processing) return;
			form.is_processing = true;
			const formdata = Array.from(new FormData(form)).reduce((obj, [key, value]) => { obj[key] = value; return obj; }, {});
			const data = { formdata };

			// バリデーションPHPに送信
			fetch(form.validator_url, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data),
			})
				.then(response => response.json())
				.then(data => {
					form.is_processing = false;
					form.formdata = formdata;
					form.formdata_original = data.form;
					form.targets = data.targets;
					form.errors = data.errors;
					console.log(data);
				})
			;
		});

		// 個別バリデーション実行関数用意
		const valid_func = e => {
			const element = e.target;
			const group = element.getAttribute('data-validon-group');
			const name = element.getAttribute('name');

			setTimeout(() => {
				
				// 他に同じ group 名を持つ要素にフォーカスが移った場合は発動しない。
				if(Array.from(form.querySelectorAll(`[data-validon-group="${group}"]:focus`)).filter(el => el !== element).length) return;
	
				// バリデーションPHPに送信
				const formdata = Array.from(new FormData(form)).reduce((obj, [key, value]) => { obj[key] = value; return obj; }, {});
				const data = {
					formdata,
					target_name: name,
				};
				fetch(form.validator_url, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify(data),
				})
			}, 0);
		};

		// 個別要素バリデーションの処理(partial)
		if('no'!==form.getAttribute('data-validon-partial')) {
			form.querySelectorAll('[name]').forEach(element => {
				if(element.getAttribute('data-validon-group')) {
					// data-validon-group が設定されているか
					const group = element.getAttribute('data-validon-group');
					if(Array.from(form.querySelectorAll(`[data-validon-group="${group}"]`)).filter(el=>el!==element).length) {
						// 他に data-validon-group を持つ要素がある場合は blur で発動
						element.addEventListener('blur', valid_func);
					}
				} else {
					// data-validon-group が設定されていない場合は change で発動
					element.addEventListener('change', valid_func);
				}
			});
		}

	});

});
