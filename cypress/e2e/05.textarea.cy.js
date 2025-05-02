describe('パーツテスト：textarea', () => {

	describe('【全体テスト】', () =>
	{
		it('サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/textarea/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/textarea/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/textarea/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})
	})

	describe('【要素テスト：コメント】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="comment"]').contains('コメントを入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/textarea/confirm.php');
		})
		it('何か入力したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="comment"]').contains('コメントを入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/textarea/confirm.php');
			cy.get('form#textarea').within(() => {
				cy.get('textarea[name="comment"]').type('test1\ntest2\ntest3').blur().waitVD()
				cy.get('[data-vd-error="comment"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('textarea[name="comment"]').type('test1\ntest2\ntest3').blur().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/textarea/confirm.php');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/textarea/confirm.php');
			cy.get('form#textarea').within(() => {
				cy.get('[name=comment]').should('have.value', 'test1\ntest2\ntest3')
			})
		})
		it('前後の改行は除去される', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('textarea[name="comment"]').type('\n\n\ntest1\ntest2\ntest3\n\n\n').blur().waitVD()
				cy.get('[name=comment]').should('have.value', 'test1\ntest2\ntest3')
			})
		})
	})

	describe('【要素テスト：改行コード統一】', () =>
	{
		it('改行コードを `\r\n` から `\n` に統一（ブラウザ自動変換）', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('textarea[name="comment"]').invoke('val', 'test1\r\ntest2\r\ntest3')
				cy.get('[name=comment]').should('have.value', 'test1\ntest2\ntest3')
			})
		})
		it('改行コードを `\r\n` から `\n` に統一（ブラウザ自動変換通さずValidy自動変換）', () => {
			cy.visit('https://localhost')
			cy.get('form#textarea').within(() => {
				cy.get('textarea[name="comment"]').invoke('val', 'test1\r\ntest2\r\ntest3')
				cy.get('textarea[name="comment"]').focus().blur().waitVD()
				cy.get('[name=comment]').should('have.value', 'test1\ntest2\ntest3')
			})
		})
	})
})
