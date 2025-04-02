describe('パーツテスト：file', () => {

	describe('【要素テスト：添付ファイル１】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="file1"]').contains('ファイルを選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
		})
		it('ファイルを選択したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="file1"]').contains('ファイルを選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				cy.get('input[name="file1"]').selectFile('cypress/fixtures/aaa.pdf').waitVD()
				cy.get('[data-vd-error="file1"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="file1"]').contains('ファイルを選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				cy.get('input[name="file1"]').selectFile('cypress/fixtures/aaa.pdf').waitVD()
				cy.get('input[name="files2[]"]').selectFile(['cypress/fixtures/bbb.pdf', 'cypress/fixtures/ccc.pdf']).waitVD() // 確認画面いくのに適当に選択
				cy.get('[data-vd-error="file1"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/file/confirm.php');
			cy.contains('aaa.pdf').should('be.visible');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				cy.contains('（一時アップファイル：aaa.pdf').should('be.visible');
			})
		})
		it('でかいファイルエラー', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('input[name="file1"]').selectFile('cypress/fixtures/17.6.png').waitVD()
				cy.get('[data-vd-error="file1"]').contains('ファイルサイズ合計がサーバの設定を超えています。（ファイル合計 8MB まで）').should('be.visible')
			})
		})
	})

	describe('【要素テスト：添付ファイル２】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="files2"]').contains('ファイルを２つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
		})
		it('ファイルを２つ選択したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="files2"]').contains('ファイルを２つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				// １つだけだとエラー
				cy.get('input[name="files2[]"]').selectFile('cypress/fixtures/aaa.pdf').waitVD()
				cy.get('[data-vd-error="files2"]').contains('ファイルを２つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				// ２つ選択すればエラー消える
				cy.get('input[name="files2[]"]').selectFile(['cypress/fixtures/aaa.pdf', 'cypress/fixtures/bbb.pdf']).waitVD()
				cy.get('[data-vd-error="files2"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="files2"]').contains('ファイルを２つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				cy.get('input[name="file1"]').selectFile('cypress/fixtures/aaa.pdf').waitVD() // 確認画面いくのに適当に選択
				cy.get('input[name="files2[]"]').selectFile(['cypress/fixtures/bbb.pdf', 'cypress/fixtures/ccc.pdf']).waitVD()
				cy.get('[data-vd-error="files2"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/file/confirm.php');
			cy.contains('aaa.pdf').should('be.visible');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/file/confirm.php');
			cy.get('form#file').within(() => {
				cy.contains('（一時アップファイル： bbb.pdf ').should('be.visible');
				cy.contains('ccc.pdf').should('be.visible');
			})
		})
	})
})
