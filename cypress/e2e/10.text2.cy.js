describe('パーツテスト： text2', () => {

	describe('【要素テスト：テキスト】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#text2').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="text"]').contains('テキストを入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/text2/confirm.php')
		})
		it('未選択状態でクリック→ blur するだけでエラーが出るか', () => {
			cy.visit('https://localhost')
			cy.get('form#text2').within(() => {
				cy.get('input[name="text"]').trigger('click').trigger('blur').waitVD()
				cy.get('[data-vd-error="text"]').contains('テキストを入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/text2/confirm.php')
		})
		it('確認画面→戻るで値が保持されているか', () => {
			cy.visit('https://localhost')
			cy.get('form#text2').within(() => {
				cy.get('input[name="text"]').type('あい<a>う').waitVD()
				cy.get('input[name="text_b"]').type('かき<a>く').waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/text2/confirm.php')
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/text2/confirm.php')
			cy.get('input[name="text"]').should('have.value', 'あい＜ａ＞う')
			cy.get('input[name="text_b"]').should('have.value', 'かき＜ａ＞く')
		})
	})
})
