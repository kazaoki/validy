describe('パーツテスト：radio', () => {

	describe('【全体テスト】', () =>
	{
		it('サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#radio').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/radio/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#radio').within(() => {
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/radio/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#radio').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/radio/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})
	})

	describe('【要素テスト：性別】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#radio').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="gender"]').contains('性別をいずれか選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/radio/confirm.php');
		})
		it('何か選択していればエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#radio').within(() => {
				cy.get('input[name="gender"]').check('女性').waitVD()
				cy.get('[data-vd-error="gender"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/radio/confirm.php');
		})
	})
})
