const { test, expect } = require('@playwright/test');
const { waitVD, fixture } = require('./helpers');

// kz-file は shadow DOM を使うが、Playwright の locator は自動で貫通する
function kzFileInput(form, name) {
	return form.locator(`kz-file[name="${name}"] input[type="file"]`);
}

test.describe('パーツテスト：kz-file', () => {
	test.describe('【要素テスト：写真】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="photo"]')).toContainText(
				'1つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="photo"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/kz-file/confirm.php');
		});

		test('ファイルを選択したらエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="photo"]')).toContainText(
				'1つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="photo"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/kz-file/confirm.php');

			await kzFileInput(form, 'photo').setInputFiles(
				fixture('イチゴ_small.jpg'),
			);
			await waitVD(page, 100);
			await waitVD(page); // waitVDはこっちにもかける
			await expect(form.locator('[data-vd-error="photo"]')).toHaveText('');
		});

		test('確認画面から戻っても値保持される', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="photo"]')).toContainText(
				'1つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="photo"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/kz-file/confirm.php');

			await kzFileInput(form, 'photo').setInputFiles(
				fixture('イチゴ_small.jpg'),
			);
			await waitVD(page, 100);
			await waitVD(page); // waitVDはこっちにもかける
			await expect(form.locator('[data-vd-error="photo"]')).toHaveText('');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/kz-file\/confirm\.php/);
			await expect(
				page.locator('kz-file[name="photo"]').getByText('イチゴ_small.jpg'),
			).toBeVisible();
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/kz-file/confirm.php');
			await expect(
				page
					.locator('form#kz-file kz-file[name="photo"]')
					.getByText('イチゴ_small.jpg'),
			).toBeVisible();
		});

		test('でかいファイルエラー', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			await kzFileInput(form, 'photo').setInputFiles(fixture('17.6.png'));
			await waitVD(page, 100);
			await expect(
				form.locator('kz-file[name="photo"] .message-error'),
			).toContainText(
				/エラー: POSTデータの合計サイズが制限（\d+M）を超えています。/,
			);
			await expect(
				form.locator('kz-file[name="photo"] .message-error'),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：資料（３つまで）】', () => {
		test('必須でないので未選択状態でもエラー出ず確認画面へ遷移する', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			// 写真は必須なので適当に選択
			await kzFileInput(form, 'photo').setInputFiles(
				fixture('イチゴ_small.jpg'),
			);
			await waitVD(page, 100);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/kz-file\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/kz-file/confirm.php');
			await expect(
				page
					.locator('form#kz-file kz-file[name="photo"]')
					.getByText('イチゴ_small.jpg'),
			).toBeVisible();
		});

		test('５つ選択するとエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#kz-file');
			// 写真は必須なので適当に選択
			await kzFileInput(form, 'photo').setInputFiles(
				fixture('イチゴ_small.jpg'),
			);
			await waitVD(page, 100);
			await expect(
				form.locator('kz-file[name="photo"]').getByText('イチゴ_small.jpg'),
			).toBeVisible();
			await waitVD(page);

			await kzFileInput(form, 'documents').setInputFiles([
				fixture('aaa.pdf'),
				fixture('bbb.pdf'),
				fixture('ccc.pdf'),
				fixture('ddd.pdf'),
				fixture('eee.pdf'),
			]);
			await waitVD(page, 100);
			await waitVD(page); // waitVDはこっちにもかける
			await expect(
				form
					.locator('kz-file[name="documents"]')
					.getByText('アップロードできるファイルは 3 個までです。')
					.first(),
			).toBeVisible();
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			// ２つはエラーでも３個は選択されるので確認画面へ問題なく遷移する
			await expect(page).toHaveURL(/\/forms\/kz-file\/confirm\.php/);
			await expect(
				page.locator('kz-file[name="documents"]').getByText('aaa.pdf'),
			).toBeVisible();
			await expect(
				page.locator('kz-file[name="documents"]').getByText('bbb.pdf'),
			).toBeVisible();
			await expect(
				page.locator('kz-file[name="documents"]').getByText('ccc.pdf'),
			).toBeVisible();
		});
	});
});
