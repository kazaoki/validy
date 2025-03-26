const { defineConfig } = require("cypress");

module.exports = defineConfig({
	e2e: {
		browser: 'chrome', // ブラウザをChromeに固定
		setupNodeEvents(on, config) {
			// implement node event listeners here
		},
	},
});
