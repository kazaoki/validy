
window.addEventListener('DOMContentLoaded', () => {

	// console.log('!!!!!!!!!!!');

	document.querySelectorAll('[data-validon]').forEach(form => {

		console.log(form);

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

		// 個別要素バリデーションの処理(partial)
		if('no'!=form.getAttribute('data-validon-partial')) {
			form.querySelectorAll('[name]').forEach(element => {
				element.addEventListener('change', e => {
					const name = element.getAttribute('data-validon-name') || element.getAttribute('name');

					// 他に同じnameを持つ要素にフォーカスがある場合は発動しない。（グループ挙動）
					if(Array.from(form.querySelectorAll(`[data-validon-name="${name}"]:focus`)).filter(el => el !== element).length) {
						form.is_processing = false;
						console.log('GG')
						return;
					}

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
				});
			});
		}

	});

});
