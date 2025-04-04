describe('パーツテスト：kz-file', () => {

	describe('【要素テスト：写真】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="photo"]').contains('1つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/kz-file/confirm.php')
		})
		it('ファイルを選択したらエラーメッセージ消える', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="photo"]').contains('1つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/kz-file/confirm.php')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().find('input[type="file"]').selectFile('cypress/fixtures/イチゴ_small.jpg', {force:true}).waitVD(100)
				cy.get('input[name="photo"]').waitVD() // waitDVはこっちにもかける
				cy.get('[data-vd-error="photo"]').should('be.empty')
			})
		})
		it('確認画面から戻っても値保持される', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="photo"]').contains('1つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/kz-file/confirm.php')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().find('input[type="file"]').selectFile('cypress/fixtures/イチゴ_small.jpg', {force:true}).waitVD(100)
				cy.get('input[name="photo"]').waitVD() // waitDVはこっちにもかける
				cy.get('[data-vd-error="photo"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/kz-file/confirm.php')
			cy.get('kz-file[name="photo"]').shadow().contains('イチゴ_small.jpg').should('be.visible')
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/kz-file/confirm.php')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().contains('イチゴ_small.jpg').should('be.visible')
			})
		})
		it('でかいファイルエラー', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().within(() => { // into shadow DOM
					cy.get('input[type="file"]').selectFile('cypress/fixtures/17.6.png', {force:true}).waitVD(100)
					cy.get('.message-error').contains(/エラー: POSTデータの合計サイズが制限（\d+M）を超えています。/).should('be.visible')
				})
			})
		})
	})

	describe('【要素テスト：資料（３つまで）】', () =>
	{
		it('必須でないので未選択状態でもエラー出ず確認画面へ遷移する', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().find('input[type="file"]').selectFile('cypress/fixtures/イチゴ_small.jpg', {force:true}).waitVD(100) // 写真は必須なので適当に選択
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/kz-file/confirm.php')
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/kz-file/confirm.php')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().contains('イチゴ_small.jpg').should('be.visible')
			})
		})
		it('５つ選択するとエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#kz-file').within(() => {
				cy.get('kz-file[name="photo"]').shadow().find('input[type="file"]').selectFile('cypress/fixtures/イチゴ_small.jpg', {force:true}).waitVD(100) // 写真は必須なので適当に選択
				cy.get('kz-file[name="photo"]').shadow().contains('イチゴ_small.jpg').should('be.visible').waitVD()
				cy.get('kz-file[name="documents"]').shadow().find('input[type="file"]').selectFile([
					'cypress/fixtures/aaa.pdf',
					'cypress/fixtures/bbb.pdf',
					'cypress/fixtures/ccc.pdf',
					'cypress/fixtures/ddd.pdf',
					'cypress/fixtures/eee.pdf',
				], {force:true}).waitVD(100)
				cy.get('input[name="documents"]').waitVD() // waitDVはこっちにもかける
				cy.get('kz-file[name="documents"]').shadow().contains('アップロードできるファイルは 3 個までです。').should('be.visible')
				cy.get('button').contains('確認する').click().waitVD()
			})
			// ２つはエラーでも３個は選択されるので確認画面へ問題なく遷移する
			cy.url().should('be.include', '/forms/kz-file/confirm.php')
			cy.get('kz-file[name="documents"]').shadow().contains('aaa.pdf').should('be.visible')
			cy.get('kz-file[name="documents"]').shadow().contains('bbb.pdf').should('be.visible')
			cy.get('kz-file[name="documents"]').shadow().contains('ccc.pdf').should('be.visible')
		})
	})
})
