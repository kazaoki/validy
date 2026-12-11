const path = require('node:path');
const { expect } = require('@playwright/test');

/**
 * バリデーション完了を待つ（旧 Cypress の cy.waitVD() 相当）。
 *
 * vd-valid クラスが無くなるまで待つ。ただし、検証が始まる前に
 * 通過してしまわないよう、まず短い猶予時間のあいだ
 * vd-valid が付くのを待ち、付いた場合だけ消えるまで待つ。
 * 猶予時間内に付かなければ、検証が走っていないか既に終わっているものとする。
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} [ms] 先に待つ時間（ミリ秒）
 */
async function waitVD(page, ms = 0) {
	if (ms > 0) {
		await page.waitForTimeout(ms);
	}

	const validating = page.locator('.vd-valid');

	// 検証開始（vd-valid が付く）を短時間だけ待つ
	let started = false;
	const deadline = Date.now() + 500;
	while (Date.now() < deadline) {
		if ((await validating.count()) > 0) {
			started = true;
			break;
		}
		await page.waitForTimeout(20);
	}

	if (started) {
		await expect
			.poll(async () => validating.count(), { timeout: 30 * 1000 })
			.toBe(0);
	}
}

/**
 * 既存の cypress/fixtures/ 配下のファイルパスを返す。
 * fixture は移動せず、そのまま参照する。
 *
 * @param {string} name ファイル名
 * @returns {string} 絶対パス
 */
function fixture(name) {
	return path.join(__dirname, '..', 'cypress', 'fixtures', name);
}

module.exports = { waitVD, fixture };
