const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

// Cypress の trigger() 相当。イベントを直接発火する
async function trigger(page, locator, eventName) {
	await locator.dispatchEvent(eventName);
	await waitVD(page);
}

async function expectError(form, name) {
	await expect(form.locator(`[data-vd-error="${name}"]`)).toContainText(
		'必ず選択してください。',
	);
	await expect(form.locator(`[data-vd-error="${name}"]`)).toBeVisible();
}

async function expectNoError(form, name) {
	await expect(form.locator(`[data-vd-error="${name}"]`)).toHaveText('');
}

test.describe('パーツテスト： events', () => {
	test.describe('【要素テスト：都道府県1】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#events');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expectError(form, 'pref');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択状態でクリック→ blur するだけでエラーが出るか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref = form.locator('select[name="pref"]');
			await trigger(page, pref, 'click');
			await trigger(page, pref, 'blur');
			await expectError(form, 'pref');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});
	});

	test.describe('【要素テスト：都道府県2】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#events');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expectError(form, 'pref2');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択状態でクリック→ blur するだけではエラーが出ないことを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref2 = form.locator('select[name="pref2"]');
			await trigger(page, pref2, 'click');
			await trigger(page, pref2, 'blur');
			await expectNoError(form, 'pref2');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('「青森県」選択後に未選択にした直後にエラーが出ることを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref2 = form.locator('select[name="pref2"]');
			await pref2.selectOption('青森県');
			await waitVD(page);
			await expectNoError(form, 'pref2');
			await pref2.selectOption('');
			await waitVD(page);
			await expectError(form, 'pref2');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});
	});

	test.describe('【要素テスト：都道府県3】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#events');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expectError(form, 'pref3');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択状態でクリック→ blur でもエラーが出ることを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref3 = form.locator('select[name="pref3"]');
			await trigger(page, pref3, 'click');
			await trigger(page, pref3, 'blur');
			await expectError(form, 'pref3');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('「青森県」選択後に未選択にした直後はエラーが出ず、その後 blur するとやっとエラーが出ることを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref3 = form.locator('select[name="pref3"]');
			await pref3.selectOption('青森県');
			await waitVD(page);
			await expectNoError(form, 'pref3');
			await pref3.selectOption('');
			await waitVD(page);
			await expectNoError(form, 'pref3');
			await trigger(page, pref3, 'blur');
			await expectError(form, 'pref3');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});
	});

	test.describe('【要素テスト：都道府県4】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#events');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expectError(form, 'pref4');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択でなにかキーをクリックするとエラーが出ることを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref4 = form.locator('select[name="pref4"]');
			await pref4.selectOption('');
			await waitVD(page);
			await expectNoError(form, 'pref4');
			await trigger(page, pref4, 'keydown');
			await expectError(form, 'pref4');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択エラー後、「青森県」選択後でなにかキーをクリックしないとエラーが消えないことを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref4 = form.locator('select[name="pref4"]');
			await trigger(page, pref4, 'keydown');
			await expectError(form, 'pref4');
			await pref4.selectOption('青森県');
			await waitVD(page);
			await expectError(form, 'pref4');
			await pref4.blur();
			await waitVD(page);
			await expectError(form, 'pref4');
			await trigger(page, pref4, 'click');
			await expectError(form, 'pref4');
			await trigger(page, pref4, 'keydown');
			await expectNoError(form, 'pref4');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択で右クリックするとエラーが出ることを確認', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref4 = form.locator('select[name="pref4"]');
			await pref4.selectOption('');
			await waitVD(page);
			await expectNoError(form, 'pref4');
			await trigger(page, pref4, 'contextmenu');
			await expectError(form, 'pref4');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});

		test('未選択エラー後、「青森県」選択後で右クリックしないとエラーが消えないことを確認', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#events');
			const pref4 = form.locator('select[name="pref4"]');
			await trigger(page, pref4, 'contextmenu');
			await expectError(form, 'pref4');
			await pref4.selectOption('青森県');
			await waitVD(page);
			await expectError(form, 'pref4');
			await pref4.blur();
			await waitVD(page);
			await expectError(form, 'pref4');
			await trigger(page, pref4, 'click');
			await expectError(form, 'pref4');
			await trigger(page, pref4, 'contextmenu');
			await expectNoError(form, 'pref4');
			expect(page.url()).not.toContain('/forms/events/confirm.php');
		});
	});
});
