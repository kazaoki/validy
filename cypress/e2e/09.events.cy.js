describe('パーツテスト： events', () => {

	describe('【要素テスト：都道府県1】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択状態でクリック→ blur するだけでエラーが出るか', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref"]').trigger('click').trigger('blur').waitVD()
				cy.get('[data-vd-error="pref"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
	})
	describe('【要素テスト：都道府県2】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref2"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択状態でクリック→ blur するだけではエラーが出ないことを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref2"]').trigger('click').trigger('blur').waitVD()
				cy.get('[data-vd-error="pref2"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('「青森県」選択後に未選択にした直後にエラーが出ることを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref2"]').select('青森県').waitVD()
				cy.get('[data-vd-error="pref2"]').should('be.empty')
				cy.get('select[name="pref2"]').select('').waitVD()
				cy.get('[data-vd-error="pref2"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
	})
	describe('【要素テスト：都道府県3】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref3"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択状態でクリック→ blur でもエラーが出ることを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref3"]').trigger('click').trigger('blur').waitVD()
				cy.get('[data-vd-error="pref3"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('「青森県」選択後に未選択にした直後はエラーが出ず、その後 blur するとやっとエラーが出ることを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref3"]').select('青森県').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
				cy.get('select[name="pref3"]').select('').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
				cy.get('select[name="pref3"]').trigger('blur').waitVD()
				cy.get('[data-vd-error="pref3"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
	})
	describe('【要素テスト：都道府県4】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択でなにかキーをクリックするとエラーが出ることを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref4"]').select('').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
				cy.get('select[name="pref4"]').trigger('keydown').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択エラー後、「青森県」選択後でなにかキーをクリックしないとエラーが消えないことを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref4"]').trigger('keydown').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').select('青森県').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').blur().waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').trigger('click').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').trigger('keydown').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択で右クリックするとエラーが出ることを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref4"]').select('').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
				cy.get('select[name="pref4"]').trigger('contextmenu').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
		it('未選択エラー後、「青森県」選択後で右クリックしないとエラーが消えないことを確認', () => {
			cy.visit('https://localhost')
			cy.get('form#events').within(() => {
				cy.get('select[name="pref4"]').trigger('contextmenu').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').select('青森県').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').blur().waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').trigger('click').waitVD()
				cy.get('[data-vd-error="pref4"]').contains('必ず選択してください。').should('be.visible')
				cy.get('select[name="pref4"]').trigger('contextmenu').waitVD()
				cy.get('[data-vd-error="pref3"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/events/confirm.php')
		})
	})
})
