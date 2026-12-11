const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

// 値で絞ってチェックし、blur してから検証完了を待つ
async function checkMedia(page, form, value) {
	const input = form.locator(`input[name="media[]"][value="${value}"]`);
	await input.check();
	await input.blur();
	await waitVD(page);
}

test.describe('パーツテスト： relay', () => {
	test.describe('【要素テスト：知った媒体】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#relay');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="media"]')).toContainText(
				'1つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="media"]')).toBeVisible();
			await expect(form.locator('[data-vd-error="media_etc"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/relay/confirm.php');
		});

		test('選択済みならエラーメッセージ消える', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#relay');
			await checkMedia(page, form, 'ちらし');
			await checkMedia(page, form, '知り合い');
			await expect(form.locator('[data-vd-error="media"]')).toHaveText('');
			await expect(form.locator('[data-vd-error="media_etc"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/relay/confirm.php');
		});

		test('「その他」選択済みならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#relay');
			await checkMedia(page, form, 'ちらし');
			await checkMedia(page, form, '知り合い');
			await checkMedia(page, form, 'その他');
			await expect(form.locator('[data-vd-error="media"]')).toHaveText('');
			await expect(form.locator('[data-vd-error="media_etc"]')).toContainText(
				'その他を入力してください。',
			);
			await expect(form.locator('[data-vd-error="media_etc"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/relay/confirm.php');
		});

		test('「その他」選択済みでもその他テキスト入力されたらエラーメッセージ消える', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#relay');
			await checkMedia(page, form, 'ちらし');
			await checkMedia(page, form, '知り合い');
			await checkMedia(page, form, 'その他');
			await expect(form.locator('[data-vd-error="media"]')).toHaveText('');
			await expect(form.locator('[data-vd-error="media_etc"]')).toContainText(
				'その他を入力してください。',
			);
			await expect(form.locator('[data-vd-error="media_etc"]')).toBeVisible();

			const etc = form.locator('input[name="media_etc"]');
			await etc.fill('テスト');
			await etc.blur();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="media_etc"]')).toHaveText('');

			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/relay\/confirm\.php/);
		});
	});
});
