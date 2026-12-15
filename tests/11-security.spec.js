const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

// 脆弱性テスト第一弾。
// フォームごとに繰り返さず、攻撃の種類ごとに分けてValidy本体へ直接ぶつける。
// 担当範囲外（SQLインジェクション、メールヘッダーインジェクション等）は入れない。

const VALIDATOR = '/validy/validy.php';

// PHPの警告・エラー・スタックトレースが応答に混ざっていないことを確認する
function expectNoPhpLeak(text) {
	expect(text, `警告が漏れていないこと。応答: ${text.slice(0, 500)}`).not.toMatch(
		/Warning|Fatal error|Parse error|Deprecated|Stack trace|on line/,
	);
}

// validy.php のAjax検証エンドポイントへ直接POSTする
async function postValidate(request, rules, encodedFormdata, extra = {}) {
	// 実ブラウザは必ず _vd_adds を付けて送るため、指定が無ければ補う
	if (
		'string' === typeof encodedFormdata &&
		!encodedFormdata.includes('_vd_adds')
	) {
		encodedFormdata +=
			(encodedFormdata ? '&' : '') +
			'_vd_adds=' +
			encodeURIComponent('{}');
	}
	const query = null === rules ? '' : `?rules=${encodeURIComponent(rules)}`;
	const response = await request.post(`${VALIDATOR}${query}`, {
		form: {
			mode: 'ajax-validate',
			encoded_formdata: encodedFormdata,
			...extra,
		},
	});
	const text = await response.text();
	expectNoPhpLeak(text);
	let json = null;
	try {
		json = JSON.parse(text);
	} catch {
		// JSONで返らない場合は応答本文を出して原因が分かるようにする
		expect(json, `JSONで返ること。応答: ${text.slice(0, 500)}`).not.toBeNull();
	}
	return { response, text, json };
}

test.describe('脆弱性テスト：ルールファイルの読み込み', () => {
	// rulesクエリで rules/ 配下以外を読ませようとする試みは、すべて弾かれること
	const traversals = [
		'../text',
		'../../validy',
		'..%2ftext',
		'....//text',
		'text.php',
		'/etc/passwd',
		'under/../../text',
		'text%00',
		'text;rm',
		'nonexistent-rule',
	];
	for (const rules of traversals) {
		test(`rules=${rules} は読み込まれない`, async ({ request }) => {
			const { json } = await postValidate(request, rules, 'onamae=test');
			expect(json, 'JSONで返ること').not.toBeNull();
			expect(json.fatal, 'fatalで弾かれること').toBeTruthy();
			expect(json.errors).toBeUndefined();
		});
	}

	test('rulesクエリが無い場合は弾かれる', async ({ request }) => {
		const { json } = await postValidate(request, null, 'onamae=test');
		expect(json).not.toBeNull();
		expect(json.fatal).toBeTruthy();
	});

	test('正しいrulesでは通常どおり検証できる', async ({ request }) => {
		const { json } = await postValidate(request, 'text', 'onamae=');
		expect(json).not.toBeNull();
		expect(json.fatal).toBeUndefined();
		expect(json.errors.onamae).toContain('お名前を入力してください');
	});
});

test.describe('脆弱性テスト：リクエスト形式', () => {
	test('modeが無い場合は400で弾かれる', async ({ request }) => {
		const response = await request.post(`${VALIDATOR}?rules=text`, {
			form: { encoded_formdata: 'onamae=test' },
		});
		expect(response.status()).toBe(400);
		expectNoPhpLeak(await response.text());
	});

	test('modeが不正な場合は400で弾かれる', async ({ request }) => {
		const response = await request.post(`${VALIDATOR}?rules=text`, {
			form: { mode: 'something-else', encoded_formdata: 'onamae=test' },
		});
		expect(response.status()).toBe(400);
		expectNoPhpLeak(await response.text());
	});

	test('encoded_formdataが無くても警告を漏らさない', async ({ request }) => {
		const response = await request.post(`${VALIDATOR}?rules=text`, {
			form: { mode: 'ajax-validate' },
		});
		const text = await response.text();
		expectNoPhpLeak(text);
		expect(
			() => JSON.parse(text),
			`JSONで返ること。応答: ${text.slice(0, 500)}`,
		).not.toThrow();
	});

	test('encoded_formdataが壊れていても警告を漏らさない', async ({
		request,
	}) => {
		const { json } = await postValidate(request, 'text', '%%%[[[==&==');
		expect(json, 'JSONで返ること').not.toBeNull();
	});
});

test.describe('脆弱性テスト：型のすり替え・異常な入力', () => {
	const cases = [
		['文字列の項目へ配列を送る', 'onamae[]=a&onamae[]=b'],
		['配列の項目へ文字列を送る', 'mail=notarray&onamae=test'],
		['入れ子の項目へ文字列を送る', 'position=notarray&onamae=test'],
		[
			'_vd_addsへ壊れたJSONを送る',
			'onamae=test&_vd_adds=' + encodeURIComponent('{broken json'),
		],
		[
			'_vd_addsへ配列を送る',
			'onamae=test&_vd_adds[]=' + encodeURIComponent('x'),
		],
		[
			'ファイルサイズへ文字列を送る',
			'onamae=test&_vd_adds=' +
				encodeURIComponent(
					JSON.stringify({
						files: { photo: { files: [{ size: 'abc' }] } },
					}),
				),
		],
		[
			'ファイルサイズへ負数を送る',
			'onamae=test&_vd_adds=' +
				encodeURIComponent(
					JSON.stringify({
						files: { photo: { files: [{ size: -1 }] } },
					}),
				),
		],
		['__proto__というキー名を送る', '__proto__[polluted]=yes&onamae=test'],
		['constructorというキー名を送る', 'constructor[x]=yes&onamae=test'],
	];
	for (const [name, encoded] of cases) {
		test(name, async ({ request }) => {
			const { response, json } = await postValidate(request, 'text', encoded);
			expect(response.status(), '500にならないこと').toBeLessThan(500);
			expect(json, 'JSONで返ること').not.toBeNull();
		});
	}

	test('深い入れ子を送っても警告を漏らさない', async ({ request }) => {
		let key = 'a';
		for (let i = 0; i < 50; i++) key += '[b]';
		const { response, json } = await postValidate(
			request,
			'text',
			`${key}=x&onamae=test`,
		);
		expect(response.status()).toBeLessThan(500);
		expect(json).not.toBeNull();
	});

	test('大量のキーを送っても警告を漏らさない', async ({ request }) => {
		const encoded = Array.from(
			{ length: 500 },
			(_, i) => `k${i}=v`,
		).join('&');
		const { response, json } = await postValidate(
			request,
			'text',
			`${encoded}&onamae=test`,
		);
		expect(response.status()).toBeLessThan(500);
		expect(json).not.toBeNull();
	});

	test('上限を超えるファイルサイズはエラーになる', async ({ request }) => {
		const encoded =
			'onamae=test&_vd_adds=' +
			encodeURIComponent(
				JSON.stringify({
					files: { photo: { files: [{ size: 1024 * 1024 * 1024 }] } },
				}),
			);
		const { json } = await postValidate(request, 'text', encoded);
		expect(json).not.toBeNull();
		expect(json.errors.photo).toBeTruthy();
	});
});

test.describe('脆弱性テスト：XSS', () => {
	test('確認画面で入力値が実行されず文字列として表示される', async ({
		page,
	}) => {
		const payload = '"><svg onload="window.__vd_xss=1">';
		await page.goto('/');
		const form = page.locator('form#text');
		await form.getByRole('link', { name: /サンプルセット/ }).click();
		await waitVD(page);
		await form.locator('input[name="onamae"]').fill(payload);
		await form.getByRole('button', { name: /確認する/ }).click();
		await waitVD(page);
		await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
		expect(
			await page.evaluate(() => window.__vd_xss),
			'スクリプトが実行されていないこと',
		).toBeUndefined();
		// 入力値は全角化されて表示されるため、半角のままでは一致しない。
		// 実行されていないこと（上の確認）が本題で、表示は全角版で確認する
		await expect(page.locator('body')).toContainText(
			// ダブルクォートは全角化されない
			'"><svg onload="window.__vd_xss=1">'.replace(/[!-~ ]/g, (c) => {
				if (' ' === c) return '　';
				if ('"' === c) return c;
				return String.fromCharCode(c.charCodeAt(0) + 0xfee0);
			}),
		);
	});

	test('エラーメッセージ内のHTMLが実行されない', async ({ page }) => {
		// ルールが入力値をエラー文へ含める書き方を想定し、応答を差し替えて確認する
		const payload = '<img src=x onerror="window.__vd_xss=1">';
		await page.route('**/validy/validy.php?rules=text*', async (route) => {
			await route.fulfill({
				contentType: 'application/json',
				body: JSON.stringify({
					errors: { onamae: payload },
					rawdata: {},
					formdata_json: '{}',
					changed: [],
				}),
			});
		});
		await page.goto('/');
		const form = page.locator('form#text');
		await form.locator('input[name="onamae"]').fill('test');
		await page.evaluate(() =>
			document.querySelector('form#text').validy.valid(),
		);
		await expect(form.locator('[data-vd-error="onamae"]')).toContainText(
			payload,
		);
		expect(
			await page.evaluate(() => window.__vd_xss),
			'スクリプトが実行されていないこと',
		).toBeUndefined();
	});
});

test.describe('脆弱性テスト：CSRF（代表フォーム）', () => {
	// textフォームのsend.phpで確認する。全フォームで繰り返す必要はない
	const validFields = {
		onamae: '山田一郎',
		'position[lat]': '99.000',
		'position[lng]': '111.222',
		'mail[0]': 'AAA',
		'mail[1]': 'BBB',
		'mail[2]': 'CCC',
		'mailB[0]': 'DDD',
	};

	async function fetchToken(request) {
		const response = await request.get('/');
		const html = await response.text();
		const formHtml = html.match(/<form[^>]*id="text"[\s\S]*?<\/form>/);
		expect(formHtml, 'textフォームが見つかること').not.toBeNull();
		const token = formHtml[0].match(
			/name="_csrf"\s+value="([^"]+)"/,
		);
		expect(token, 'CSRFトークンが見つかること').not.toBeNull();
		return token[1];
	}

	test('正しいトークンではCSRFチェックを通る', async ({ request }) => {
		const token = await fetchToken(request);
		const response = await request.post('/forms/text/send.php', {
			form: { ...validFields, _csrf: token },
		});
		const text = await response.text();
		expect(text).toContain('CSRFチェック ... OK');
	});

	test('トークンなしではCSRFチェックで失敗する', async ({ request }) => {
		await fetchToken(request);
		const response = await request.post('/forms/text/send.php', {
			form: { ...validFields },
		});
		const text = await response.text();
		expectNoPhpLeak(text);
		expect(text).toContain('CSRFチェック ... 失敗');
	});

	test('改変したトークンではCSRFチェックで失敗する', async ({ request }) => {
		const token = await fetchToken(request);
		const response = await request.post('/forms/text/send.php', {
			form: { ...validFields, _csrf: token + 'x' },
		});
		const text = await response.text();
		expect(text).toContain('CSRFチェック ... 失敗');
	});

	test('空のトークンではCSRFチェックで失敗する', async ({ request }) => {
		await fetchToken(request);
		const response = await request.post('/forms/text/send.php', {
			form: { ...validFields, _csrf: '' },
		});
		const text = await response.text();
		expect(text).toContain('CSRFチェック ... 失敗');
	});
});
