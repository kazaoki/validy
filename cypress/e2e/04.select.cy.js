describe('パーツテスト：select', () => {

	describe('【全体テスト】', () =>
	{
		it('サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/select/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/select/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/select/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})
	})

	describe('【要素テスト：都道府県】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref"]').contains('都道府県を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/select/confirm.php');
		})
		it('どれか選択状態したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="pref"]').contains('都道府県を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/select/confirm.php');
			cy.get('form#select').within(() => {
				cy.get('select[name="pref"]').select('宮城県').blur().waitVD()
				cy.get('[data-vd-error="pref"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('select[name="pref"]').select('宮城県').blur().waitVD()
				cy.get('select[name="license[]"]').select('資格1').blur().waitVD() // 確認画面いくのに適当に選択
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/select/confirm.php');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/select/confirm.php');
			cy.get('form#select').within(() => {
				cy.get('[name=pref] option[value="宮城県"]').should('be.selected');
			})
		})
	})

	describe('【要素テスト：取得免許】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="license"]').contains('取得免許を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/select/confirm.php');
		})
		it('どれか選択状態したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="license"]').contains('取得免許を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/select/confirm.php');
			cy.get('form#select').within(() => {
				cy.get('select[name="license[]"]').select('資格3').blur().waitVD()
				cy.get('[data-vd-error="license"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#select').within(() => {
				cy.get('select[name="pref"]').select('宮城県').blur().waitVD() // 確認画面いくのに適当に選択
				cy.get('select[name="license[]"]').select(['資格1', '資格3', '資格5']).blur().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/select/confirm.php');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/select/confirm.php');
			cy.get('form#select').within(() => {
				cy.get('[name="license[]"]').invoke('val').should('deep.equal', ['資格1', '資格3', '資格5']);
			})
		})
	})
})
