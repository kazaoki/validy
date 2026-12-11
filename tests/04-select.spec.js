const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

test.describe('パーツテスト：select', () => {
	test.describe('【全体テスト】', () => {
		test('サンプルセットで確認画面へ遷移できるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/select\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/select\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/select\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：都道府県】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="pref"]')).toContainText(
				'都道府県を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="pref"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/select/confirm.php');
		});

		test('どれか選択状態したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="pref"]')).toContainText(
				'都道府県を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="pref"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/select/confirm.php');

			const pref = form.locator('select[name="pref"]');
			await pref.selectOption('宮城県');
			await pref.blur();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="pref"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			const pref = form.locator('select[name="pref"]');
			await pref.selectOption('宮城県');
			await pref.blur();
			await waitVD(page);
			const license = form.locator('select[name="license[]"]');
			await license.selectOption('資格1'); // 確認画面いくのに適当に選択
			await license.blur();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/select\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/select/confirm.php');
			await expect(page.locator('form#select [name="pref"]')).toHaveValue(
				'宮城県',
			);
		});
	});

	test.describe('【要素テスト：取得免許】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="license"]')).toContainText(
				'取得免許を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="license"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/select/confirm.php');
		});

		test('どれか選択状態したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="license"]')).toContainText(
				'取得免許を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="license"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/select/confirm.php');

			const license = form.locator('select[name="license[]"]');
			await license.selectOption('資格3');
			await license.blur();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="license"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#select');
			const pref = form.locator('select[name="pref"]');
			await pref.selectOption('宮城県'); // 確認画面いくのに適当に選択
			await pref.blur();
			await waitVD(page);
			const license = form.locator('select[name="license[]"]');
			await license.selectOption(['資格1', '資格3', '資格5']);
			await license.blur();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/select\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/select/confirm.php');
			await expect(page.locator('form#select [name="license[]"]')).toHaveValues(
				['資格1', '資格3', '資格5'],
			);
		});
	});
});
