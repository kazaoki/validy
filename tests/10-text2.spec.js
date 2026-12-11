const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

// テキストとテキストBへ入力する
async function fillTexts(page, form) {
	await form.locator('input[name="text"]').fill('あい<a>う');
	await waitVD(page);
	await form.locator('input[name="text_b"]').fill('かき<a>く');
	await waitVD(page);
}

test.describe('パーツテスト： text2', () => {
	test.describe('【要素テスト：テキスト】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="text"]')).toContainText(
				'テキストを入力してください。',
			);
			await expect(form.locator('[data-vd-error="text"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/text2/confirm.php');
		});

		test('未選択状態でクリック→ blur するだけでエラーが出るか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			const text = form.locator('input[name="text"]');
			await text.dispatchEvent('click');
			await text.dispatchEvent('blur');
			await waitVD(page);
			await expect(form.locator('[data-vd-error="text"]')).toContainText(
				'テキストを入力してください。',
			);
			await expect(form.locator('[data-vd-error="text"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/text2/confirm.php');
		});

		test('確認画面→戻るで値が保持されているか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await fillTexts(page, form);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/text2/confirm.php');
			await expect(page.locator('input[name="text"]')).toHaveValue(
				'あい＜ａ＞う',
			);
			await expect(page.locator('input[name="text_b"]')).toHaveValue(
				'かき＜ａ＞く',
			);
		});
	});

	test.describe('【要素テスト：特殊送信ボタン】', () => {
		test('「確認する」ボタン押下なら確認画面に「submitter」情報はいかない', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await fillTexts(page, form);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
			await expect(page.getByText('submitter')).toHaveCount(0);
		});

		test('「submitter」ボタン押下なら確認画面に「submitter」情報がいく', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await fillTexts(page, form);
			await form.locator('input[value="submitter"]').click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
			await expect(page.getByText('submitter').first()).toBeVisible();
		});
	});

	test.describe('【要素テスト：特殊送信ボタン2】', () => {
		test('「確認する」ボタン押下なら確認画面に「vd-submit」情報はいかない', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await fillTexts(page, form);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
			await expect(page.getByText('vd-submit')).toHaveCount(0);
		});

		test('「vd-submit」ボタン押下なら確認画面に「vd-submit」情報がいく', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await fillTexts(page, form);
			await form.locator('input[value="vd-submit"]').click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
			await expect(page.getByText('vd-submit').first()).toBeVisible();
		});

		// 元のテストでは it.only だったが、他のテストが実行されなくなるため通常の test にした
		test('「vd-submit」ボタン押下エラー→再入力→確認する→「vd-submit」情報はいかない', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#text2');
			await form.locator('input[name="text"]').fill('あい<a>う');
			await waitVD(page);
			await form.locator('input[value="vd-submit"]').click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="text_b"]')).toContainText(
				'テキストBを入力してください。',
			);
			await expect(form.locator('[data-vd-error="text_b"]')).toBeVisible();
			await form.locator('input[name="text_b"]').fill('かき<a>く');
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/text2\/confirm\.php/);
		});
	});
});
