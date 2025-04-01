describe('パーツテスト：text', () => {

	describe('【全体テスト】', () =>
	{
		it('サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/text/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/text/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/text/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})
	})

	describe('【要素テスト：お名前】', () =>
	{
		it('何も入ってなければエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('button').contains('確認する').click().waitVD();
				cy.get('[data-vd-error="onamae"]').contains('お名前を入力してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/text/confirm.php');
		})
		it('何か入っていればエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('input[name="onamae"]').clear().type('ABC').blur().waitVD()
				cy.get('button').contains('確認する').click().waitVD();
				cy.get('[data-vd-error="onamae"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/text/confirm.php');
		})
		it('Ajaxバリデーションテスト', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				// 半角->全角
				cy.get('input[name="onamae"]').clear().type('ABC').blur().waitVD().should('have.value', 'ＡＢＣ')
				cy.get('input[name="onamae"]').clear().type('ｱｲｳ').blur().waitVD().should('have.value', 'アイウ')
				cy.get('input[name="onamae"]').clear().type('ｶﾞｷﾞｸﾞ').blur().waitVD().should('have.value', 'ガギグ')
				cy.get('input[name="onamae"]').clear().type('　ああ　').blur().waitVD().should('have.value', 'ああ')
				cy.get('input[name="onamae"]').clear().type('　 ああ 　').blur().waitVD().should('have.value', 'ああ')
				cy.get('input[name="onamae"]').clear().type('　 　ああ　 　').blur().waitVD().should('have.value', 'ああ')
				// 未入力
				cy.get('input[name="onamae"]').clear().blur().waitVD()
				cy.get('[data-vd-error="onamae"]').contains('お名前を入力してください。').should('be.visible')
				// 入力あり
				cy.get('input[name="onamae"]').type('test').blur().waitVD()
				cy.get('[data-vd-error="onamae"]').should('be.empty')
			})
		})
		it('スラッシュが正しく扱えるか', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('input[name="onamae"]').clear().type('A\\B\\C').blur().waitVD().should('have.value', 'Ａ\\Ｂ\\Ｃ')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/text/confirm.php')
			cy.contains('Ａ\\Ｂ\\Ｃ').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
			cy.get('button').contains('戻る').should('be.visible').click().waitVD()
			cy.get('form#text').within(() => {
				cy.url().should('be.include', '/#text')
				cy.get('input[name="onamae"]').should('have.value', 'Ａ\\Ｂ\\Ｃ')
			})
		})
	})

	describe('【要素テスト：位置・追加メール（ブレース付き要素）】', () =>
	{
		it('何も入ってなければエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('input[name="position[lat]"]').focus().blur()
				cy.get('input[name="position[lng]"]').focus().blur()
				cy.get('input[name="mail[0]"]').focus().blur()
				cy.get('input[name="mail[1]"]').focus().blur()
				cy.get('input[name="mail[2]"]').focus().blur()
				cy.get('input[name="mailB[]"]').eq(1).focus().blur()
				cy.get('[data-vd-error="position[lat]"]').contains('緯度を入力してください。').should('be.visible')
				cy.get('[data-vd-error="position[lng]"]').contains('経度を入力してください。').should('be.visible')
				cy.get('[data-vd-error="mail[0]"]').contains('追加メール先1を入力してください。').should('be.visible')
				cy.get('[data-vd-error="mail[1]"]').contains('追加メール先2を入力してください。').should('be.visible')
				cy.get('[data-vd-error="mail[2]"]').contains('追加メール先3を入力してください。').should('be.visible')
				cy.get('[data-vd-error="mailB[]"]').contains('追加メール先Bを１つ以上入力してください。').should('be.visible')
				cy.get('button').contains('確認する').click().waitVD();
			})
			// 確認画面へ遷移できないことを確認
			cy.url().should('not.include', '/forms/text/confirm.php');
		})
		it('何か入っていればエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#text').within(() => {
				cy.get('input[name="position[lat]"]').clear().type('あいうABC').blur().waitVD().should('have.value', 'あいうＡＢＣ')
				cy.get('input[name="position[lng]"]').clear().type('かきくabc').blur().waitVD().should('have.value', 'かきくａｂｃ')
				cy.get('input[name="mail[0]"]').clear().type('さしすabc').blur().waitVD().should('have.value', 'さしすａｂｃ')
				cy.get('input[name="mail[1]"]').clear().type('たちつabc').blur().waitVD().should('have.value', 'たちつａｂｃ')
				cy.get('input[name="mail[2]"]').clear().type('なにぬabc').blur().waitVD().should('have.value', 'なにぬａｂｃ')
				cy.get('input[name="mailB[]"]').eq(1).clear().type('はひふabc').blur().waitVD().should('have.value', 'はひふａｂｃ')
				cy.get('[data-vd-error="position[lat]"]').should('be.empty')
				cy.get('[data-vd-error="position[lng]"]').should('be.empty')
				cy.get('[data-vd-error="mail[0]"]').should('be.empty')
				cy.get('[data-vd-error="mail[1]"]').should('be.empty')
				cy.get('[data-vd-error="mail[2]"]').should('be.empty')
				cy.get('[data-vd-error="mailB[]"]').should('be.empty')
				cy.get('input[name="onamae"]').clear().type('test').blur().waitVD()
				cy.get('button').contains('確認する').click().waitVD();
			})
			// 確認画面へ遷移できることを確認
			cy.url().should('be.include', '/forms/text/confirm.php');
		})
	})
})
