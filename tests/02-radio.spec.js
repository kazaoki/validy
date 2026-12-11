const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

test.describe('パーツテスト：radio', () => {
	test.describe('【全体テスト】', () => {
		test('サンプルセットで確認画面へ遷移できるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#radio');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/radio\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#radio');
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/radio\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#radio');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/radio\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：性別】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#radio');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="gender"]')).toContainText(
				'性別をいずれか選択してください。',
			);
			await expect(form.locator('[data-vd-error="gender"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/radio/confirm.php');
		});

		test('何か選択していればエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#radio');
			await form.locator('input[name="gender"][value="女性"]').check();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="gender"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/radio/confirm.php');
		});
	});
});
