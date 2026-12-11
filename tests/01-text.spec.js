const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

test.describe('パーツテスト：text', () => {
	test.describe('【全体テスト】', () => {
		test('サンプルセットで確認画面へ遷移できるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text');
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：お名前】', () => {
		test('何も入ってなければエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="onamae"]')).toContainText(
				'お名前を入力してください。',
			);
			await expect(form.locator('[data-vd-error="onamae"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/text/confirm.php');
		});

		test('何か入っていればエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');
			const onamae = form.locator('input[name="onamae"]');
			await onamae.fill('ABC');
			await onamae.blur();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="onamae"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/text/confirm.php');
		});

		test('Ajaxバリデーションテスト', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');
			const onamae = form.locator('input[name="onamae"]');
			const error = form.locator('[data-vd-error="onamae"]');

			// 半角->全角
			await onamae.fill('ABC');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('ＡＢＣ');

			await onamae.fill('ｱｲｳ');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('アイウ');

			await onamae.fill('ｶﾞｷﾞｸﾞ');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('ガギグ');

			await onamae.fill('　ああ　');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('ああ');

			await onamae.fill('　 ああ 　');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('ああ');

			await onamae.fill('　 　ああ　 　');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('ああ');

			// 未入力
			await onamae.fill('');
			await onamae.blur();
			await waitVD(page);
			await expect(error).toContainText('お名前を入力してください。');
			await expect(error).toBeVisible();

			// 入力あり
			await onamae.fill('test');
			await onamae.blur();
			await waitVD(page);
			await expect(error).toHaveText('');
		});

		test('スラッシュが正しく扱えるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			const onamae = form.locator('input[name="onamae"]');
			await onamae.fill('A\\B\\C');
			await onamae.blur();
			await waitVD(page);
			await expect(onamae).toHaveValue('Ａ\\Ｂ\\Ｃ');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
			await expect(page.getByText('Ａ\\Ｂ\\Ｃ')).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/#text/);
			await expect(page.locator('form#text input[name="onamae"]')).toHaveValue(
				'Ａ\\Ｂ\\Ｃ',
			);
		});
	});

	test.describe('【要素テスト：位置・追加メール（ブレース付き要素）】', () => {
		test('何も入ってなければエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');

			for (const name of [
				'position[lat]',
				'position[lng]',
				'mail[0]',
				'mail[1]',
				'mail[2]',
			]) {
				const input = form.locator(`input[name="${name}"]`);
				await input.focus();
				await input.blur();
			}
			const mailB = form.locator('input[name="mailB[]"]').nth(1);
			await mailB.focus();
			await mailB.blur();
			await waitVD(page);

			await expect(
				form.locator('[data-vd-error="position[lat]"]'),
			).toContainText('緯度を入力してください。');
			await expect(
				form.locator('[data-vd-error="position[lat]"]'),
			).toBeVisible();
			await expect(
				form.locator('[data-vd-error="position[lng]"]'),
			).toContainText('経度を入力してください。');
			await expect(
				form.locator('[data-vd-error="position[lng]"]'),
			).toBeVisible();
			await expect(form.locator('[data-vd-error="mail[0]"]')).toContainText(
				'追加メール先1を入力してください。',
			);
			await expect(form.locator('[data-vd-error="mail[0]"]')).toBeVisible();
			await expect(form.locator('[data-vd-error="mail[1]"]')).toContainText(
				'追加メール先2を入力してください。',
			);
			await expect(form.locator('[data-vd-error="mail[1]"]')).toBeVisible();
			await expect(form.locator('[data-vd-error="mail[2]"]')).toContainText(
				'追加メール先3を入力してください。',
			);
			await expect(form.locator('[data-vd-error="mail[2]"]')).toBeVisible();
			await expect(form.locator('[data-vd-error="mailB[]"]')).toContainText(
				'追加メール先Bを１つ以上入力してください。',
			);
			await expect(form.locator('[data-vd-error="mailB[]"]')).toBeVisible();

			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			// 確認画面へ遷移できないことを確認
			expect(page.url()).not.toContain('/forms/text/confirm.php');
		});

		test('何か入っていればエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text');

			const cases = [
				['position[lat]', 'あいうABC', 'あいうＡＢＣ'],
				['position[lng]', 'かきくabc', 'かきくａｂｃ'],
				['mail[0]', 'さしすabc', 'さしすａｂｃ'],
				['mail[1]', 'たちつabc', 'たちつａｂｃ'],
				['mail[2]', 'なにぬabc', 'なにぬａｂｃ'],
			];
			for (const [name, input, expected] of cases) {
				const locator = form.locator(`input[name="${name}"]`);
				await locator.fill(input);
				await locator.blur();
				await waitVD(page);
				await expect(locator).toHaveValue(expected);
			}

			const mailB = form.locator('input[name="mailB[]"]').nth(1);
			await mailB.fill('はひふabc');
			await mailB.blur();
			await waitVD(page);
			await expect(mailB).toHaveValue('はひふａｂｃ');

			for (const name of [
				'position[lat]',
				'position[lng]',
				'mail[0]',
				'mail[1]',
				'mail[2]',
				'mailB[]',
			]) {
				await expect(form.locator(`[data-vd-error="${name}"]`)).toHaveText('');
			}

			const onamae = form.locator('input[name="onamae"]');
			await onamae.fill('test');
			await onamae.blur();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			// 確認画面へ遷移できることを確認
			await expect(page).toHaveURL(/\/forms\/text\/confirm\.php/);
		});
	});
});
