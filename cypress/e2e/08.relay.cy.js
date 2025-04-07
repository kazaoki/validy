describe('パーツテスト： relay', () => {

	describe('【要素テスト：知った媒体】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#relay').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="media"]').contains('1つ以上選択してください。').should('be.visible')
				cy.get('[data-vd-error="media_etc"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/relay/confirm.php')
		})
		it('選択済みならエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#relay').within(() => {
				cy.get('input[name="media[]"]').check('ちらし').blur().waitVD()
				cy.get('input[name="media[]"]').check('知り合い').blur().waitVD()
				cy.get('[data-vd-error="media"]').should('be.empty')
				cy.get('[data-vd-error="media_etc"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/relay/confirm.php')
		})
		it('「その他」選択済みならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#relay').within(() => {
				cy.get('input[name="media[]"]').check('ちらし').blur().waitVD()
				cy.get('input[name="media[]"]').check('知り合い').blur().waitVD()
				cy.get('input[name="media[]"]').check('その他').blur().waitVD()
				cy.get('[data-vd-error="media"]').should('be.empty')
				cy.get('[data-vd-error="media_etc"]').contains('その他を入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/relay/confirm.php')
		})
		it('「その他」選択済みでもその他テキスト入力されたらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#relay').within(() => {
				cy.get('input[name="media[]"]').check('ちらし').blur().waitVD()
				cy.get('input[name="media[]"]').check('知り合い').blur().waitVD()
				cy.get('input[name="media[]"]').check('その他').blur().waitVD()
				cy.get('[data-vd-error="media"]').should('be.empty')
				cy.get('[data-vd-error="media_etc"]').contains('その他を入力してください。').should('be.visible')
				cy.get('input[name="media_etc"]').clear().type('テスト').blur().waitVD()
				cy.get('[data-vd-error="media_etc"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/relay/confirm.php')
		})
	})
})
