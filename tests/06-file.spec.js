const { test, expect } = require('@playwright/test');
const { waitVD, fixture } = require('./helpers');

test.describe('パーツテスト：file', () => {
	test.describe('【要素テスト：添付ファイル１】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toContainText(
				'ファイルを選択してください。',
			);
			await expect(form.locator('[data-vd-error="file1"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');
		});

		test('ファイルを選択したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toContainText(
				'ファイルを選択してください。',
			);
			await expect(form.locator('[data-vd-error="file1"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');

			await form
				.locator('input[name="file1"]')
				.setInputFiles(fixture('aaa.pdf'));
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toContainText(
				'ファイルを選択してください。',
			);
			await expect(form.locator('[data-vd-error="file1"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');

			await form
				.locator('input[name="file1"]')
				.setInputFiles(fixture('aaa.pdf'));
			await waitVD(page);
			// 確認画面いくのに適当に選択
			await form
				.locator('input[name="files2[]"]')
				.setInputFiles([fixture('bbb.pdf'), fixture('ccc.pdf')]);
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toHaveText('');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/file\/confirm\.php/);
			await expect(page.getByText('aaa.pdf')).toBeVisible();
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/file/confirm.php');
			await expect(
				page.locator('form#file').getByText('（一時アップファイル：aaa.pdf'),
			).toBeVisible();
		});

		test('でかいファイルエラー', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form
				.locator('input[name="file1"]')
				.setInputFiles(fixture('17.6.png'));
			await waitVD(page);
			await expect(form.locator('[data-vd-error="file1"]')).toContainText(
				'ファイルサイズ合計がサーバの設定を超えています。（ファイル合計 8MB まで）',
			);
			await expect(form.locator('[data-vd-error="file1"]')).toBeVisible();
		});
	});

	test.describe('【要素テスト：添付ファイル２】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toContainText(
				'ファイルを２つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="files2"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');
		});

		test('ファイルを２つ選択したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toContainText(
				'ファイルを２つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="files2"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');

			// １つだけだとエラー
			await form
				.locator('input[name="files2[]"]')
				.setInputFiles(fixture('aaa.pdf'));
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toContainText(
				'ファイルを２つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="files2"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');

			// ２つ選択すればエラー消える
			await form
				.locator('input[name="files2[]"]')
				.setInputFiles([fixture('aaa.pdf'), fixture('bbb.pdf')]);
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toContainText(
				'ファイルを２つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="files2"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/file/confirm.php');

			// 確認画面いくのに適当に選択
			await form
				.locator('input[name="file1"]')
				.setInputFiles(fixture('aaa.pdf'));
			await waitVD(page);
			await form
				.locator('input[name="files2[]"]')
				.setInputFiles([fixture('bbb.pdf'), fixture('ccc.pdf')]);
			await waitVD(page);
			await expect(form.locator('[data-vd-error="files2"]')).toHaveText('');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/file\/confirm\.php/);
			await expect(page.getByText('aaa.pdf')).toBeVisible();
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/file/confirm.php');
			const formAfter = page.locator('form#file');
			await expect(
				formAfter.getByText('（一時アップファイル： bbb.pdf '),
			).toBeVisible();
			await expect(formAfter.getByText('ccc.pdf')).toBeVisible();
		});
	});
});
