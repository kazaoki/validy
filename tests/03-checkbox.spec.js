const { test, expect } = require('@playwright/test');
const { waitVD } = require('./helpers');

// 値で絞ってチェックする
async function checkValue(page, form, name, value) {
	await form.locator(`input[name="${name}"][value="${value}"]`).check();
	await waitVD(page);
}

test.describe('パーツテスト：checkbox', () => {
	test.describe('【全体テスト】', () => {
		test('サンプルセットで確認画面へ遷移できるか', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/checkbox\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/checkbox\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});

		test('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /リセット/ }).click();
			await waitVD(page);
			await form.getByRole('link', { name: /サンプルセット/ }).click();
			await waitVD(page);
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(page).toHaveURL(/\/forms\/checkbox\/confirm\.php/);
			await expect(page.getByRole('button', { name: /戻る/ })).toBeVisible();
			await expect(
				page.getByRole('button', { name: /送信する/ }),
			).toBeVisible();
		});
	});

	test.describe('【要素テスト：好きな色１】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="colors_A"]')).toContainText(
				'好きな色を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="colors_A"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('何か選択していればエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_A', '紫');
			await expect(form.locator('[data-vd-error="colors_A"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('複数選択してもエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_A', '紫');
			await checkValue(page, form, 'colors_A', '未回答');
			await expect(form.locator('[data-vd-error="colors_A"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('複数選択しても確認画面では最後の要素しか渡らない', async ({
			page,
		}) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_A', '紫');
			await checkValue(page, form, 'colors_A', '未回答');
			await checkValue(page, form, 'colors_B[]', '赤'); // 確認画面へいくのに適当に選択
			await expect(form.locator('[data-vd-error="colors_A"]')).toHaveText('');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/checkbox\/confirm\.php/);
			// そして戻ると１つのみの選択になってる
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
			// "未回答"にだけチェック入ってる状態かどうか
			const formAfter = page.locator('form#checkbox');
			await expect(
				formAfter.locator('input[name="colors_A"][value="紫"]'),
			).not.toBeChecked();
			await expect(
				formAfter.locator('input[name="colors_A"][value="未回答"]'),
			).toBeChecked();
		});
	});

	test.describe('【要素テスト：好きな色２】', () => {
		test('未選択状態ならエラーメッセージ出る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);
			await expect(form.locator('[data-vd-error="colors_B"]')).toContainText(
				'好きな色を１つ以上選択してください。',
			);
			await expect(form.locator('[data-vd-error="colors_B"]')).toBeVisible();
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('何か選択していればエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_B[]', '紫');
			await expect(form.locator('[data-vd-error="colors_B"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('複数選択してもエラーメッセージ出ない', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_B[]', '紫');
			await checkValue(page, form, 'colors_B[]', '未回答');
			await expect(form.locator('[data-vd-error="colors_B"]')).toHaveText('');
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
		});

		test('複数選択して確認画面→戻っても選択状態が戻る', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			await checkValue(page, form, 'colors_A', '赤'); // 確認画面へいくのに適当に選択
			await checkValue(page, form, 'colors_B[]', '紫');
			await checkValue(page, form, 'colors_B[]', 'その他');
			await expect(form.locator('[data-vd-error="colors_B"]')).toHaveText('');
			await form.getByRole('button', { name: /確認する/ }).click();
			await waitVD(page);

			await expect(page).toHaveURL(/\/forms\/checkbox\/confirm\.php/);
			await page.getByRole('button', { name: /戻る/ }).click();
			await waitVD(page);
			expect(page.url()).not.toContain('/forms/checkbox/confirm.php');
			const formAfter = page.locator('form#checkbox');
			await expect(
				formAfter.locator('input[name="colors_B[]"][value="紫"]'),
			).toBeChecked();
			await expect(
				formAfter.locator('input[name="colors_B[]"][value="その他"]'),
			).toBeChecked();
		});

		test('「未回答」を選択するとその他の選択は外れる', async ({ page }) => {
			await page.goto('/');
			const form = page.locator('form#checkbox');
			// まず「未回答」以外をすべてチェック
			for (const value of ['赤', '青', '黄', '紫', 'その他']) {
				await checkValue(page, form, 'colors_B[]', value);
			}
			for (const value of ['赤', '青', '黄', '紫', 'その他']) {
				await expect(
					form.locator(`input[name="colors_B[]"][value="${value}"]`),
				).toBeChecked();
			}
			// 次に「未回答」をチェックして、他のチェックが外れることを確認
			await checkValue(page, form, 'colors_B[]', '未回答');
			for (const value of ['赤', '青', '黄', '紫', 'その他']) {
				await expect(
					form.locator(`input[name="colors_B[]"][value="${value}"]`),
				).not.toBeChecked();
			}
		});
	});
});
