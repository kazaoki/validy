const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

test.describe('パーツテスト：textarea', () => {
	test.describe('【全体テスト】', () => {
		test('サンプルセットで確認画面へ遷移できるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/textarea\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/textarea\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/textarea\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：コメント】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="comment"]')).toContainText(
				'コメントを入力してください。',
			);
			await expect(form.locator('[data-vd-error="comment"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/textarea/confirm.php');
		});

		test('何か入力したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="comment"]')).toContainText(
				'コメントを入力してください。',
			);
			await expect(form.locator('[data-vd-error="comment"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/textarea/confirm.php');

			const comment = form.locator('textarea[name="comment"]');
			await comment.fill('test1\ntest2\ntest3');
			await comment.blur();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="comment"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			const comment = form.locator('textarea[name="comment"]');
			await comment.fill('test1\ntest2\ntest3');
			await comment.blur();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/textarea\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/textarea/confirm.php');
			await expect(page.locator('form#textarea [name="comment"]')).toHaveValue(
				'test1\ntest2\ntest3',
			);
		});

		test('前後の改行は除去される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			const comment = form.locator('textarea[name="comment"]');
			await comment.fill('\n\n\ntest1\ntest2\ntest3\n\n\n');
			await comment.blur();
			await waitVD(page);
			await expect(form.locator('[name="comment"]')).toHaveValue(
				'test1\ntest2\ntest3',
			);
		});
	});

	test.describe('【要素テスト：改行コード統一】', () => {
		test('改行コードを `\\r\\n` から `\\n` に統一（ブラウザ自動変換）', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			const comment = form.locator('textarea[name="comment"]');
			await comment.evaluate((element) => {
				element.value = 'test1\r\ntest2\r\ntest3';
			});
			await expect(form.locator('[name="comment"]')).toHaveValue(
				'test1\ntest2\ntest3',
			);
		});

		test('改行コードを `\\r\\n` から `\\n` に統一（ブラウザ自動変換通さずValidy自動変換）', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#textarea');
			const comment = form.locator('textarea[name="comment"]');
			await comment.evaluate((element) => {
				element.value = 'test1\r\ntest2\r\ntest3';
			});
			await comment.focus();
			await comment.blur();
			await waitVD(page);
			await expect(form.locator('[name="comment"]')).toHaveValue(
				'test1\ntest2\ntest3',
			);
		});
	});
});
