// @ts-check
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
	testDir: './tests',
	// 同じ localhost のフォームを共有するため直列で実行する
	workers: 1,
	timeout: 60 * 1000,
	expect: {
		timeout: 10 * 1000,
	},
	reporter: 'list',
	use: {
		baseURL: process.env.VALIDY_BASE_URL || 'https://localhost',
		ignoreHTTPSErrors: true,
		// インストール済みの Chrome を使う
		channel: 'chrome',
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
});
