describe('パーツテスト：text', () => {

	it('サンプルセットテスト', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			cy.get('a').contains('サンプルセット').click()
			cy.get('button').contains('確認する').click()
		})
		cy.url().should('include', '/forms/text/confirm.php')
		cy.get('button').contains('戻る').should('be.visible')
		cy.get('button').contains('送信する').should('be.visible')
	})

	it('未入力テスト：全体', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			cy.get('button').contains('確認する').click()
			cy.get('.error').contains('お名前を入力してください。').should('be.visible')
			cy.get('[data-vd-error="onamae"]').contains('お名前を入力してください。').should('be.visible')
			cy.get('[data-vd-error="position[lat]"]').contains('緯度を入力してください。').should('be.visible')
			cy.get('[data-vd-error="position[lng]"]').contains('経度を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[0]"]').contains('追加メール先1を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[1]"]').contains('追加メール先2を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[2]"]').contains('追加メール先3を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mailB[]"]').contains('追加メール先Bを１つ以上入力してください。').should('be.visible')
		})
	})

	it('未入力テスト：サンプル→リセット→全体', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			cy.get('a').contains('サンプルセット').click()
			cy.get('a').contains('リセット').click()
			cy.get('button').contains('確認する').click()
			cy.get('.error').contains('お名前を入力してください。').should('be.visible')
			cy.get('[data-vd-error="onamae"]').contains('お名前を入力してください。').should('be.visible')
			cy.get('[data-vd-error="position[lat]"]').contains('緯度を入力してください。').should('be.visible')
			cy.get('[data-vd-error="position[lng]"]').contains('経度を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[0]"]').contains('追加メール先1を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[1]"]').contains('追加メール先2を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mail[2]"]').contains('追加メール先3を入力してください。').should('be.visible')
			cy.get('[data-vd-error="mailB[]"]').contains('追加メール先Bを１つ以上入力してください。').should('be.visible')
		})
	})

	it('入力テスト：お名前', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			// 半角->全角
			cy.get('input[name="onamae"]').type('ABC').blur().should('have.value', 'ＡＢＣ').clear()
			cy.get('input[name="onamae"]').type('ｱｲｳ').blur().should('have.value', 'アイウ').clear()
			cy.get('input[name="onamae"]').type('ｶﾞｷﾞｸﾞ').blur().should('have.value', 'ガギグ').clear()
			cy.get('input[name="onamae"]').type('　ああ　').blur().should('have.value', 'ああ').clear()
			cy.get('input[name="onamae"]').type('　 ああ 　').blur().should('have.value', 'ああ').clear()
			cy.get('input[name="onamae"]').type('　 　ああ　 　').blur().should('have.value', 'ああ').clear()
			// 未入力
			cy.get('input[name="onamae"]').blur()
			cy.get('[data-vd-error="onamae"]').contains('お名前を入力してください。').should('be.visible')
			// 入力あり
			cy.get('input[name="onamae"]').type('test').blur()
			cy.get('[data-vd-error="onamae"]').and('have.text', '')
		})
	})

	it('入力テスト：位置', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			// TODO: 
		})
	})

	it('入力テスト：追加メール先', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			// TODO: 
		})
	})

	it('入力テスト：追加メール先B', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			// TODO: 
		})
	})


	it('入力テスト：test', () => {
		cy.visit('https://localhost')
		cy.get('form#text').within(() => {
			// TODO: 
		})
	})

})
