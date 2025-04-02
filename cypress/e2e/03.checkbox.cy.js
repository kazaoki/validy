describe('パーツテスト：checkbox', () => {

	describe('【全体テスト】', () =>
	{
		it('サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/checkbox/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/checkbox/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})

		it('サンプルセット->リセット->サンプルセットで確認画面へ遷移できるか', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('a').contains('リセット').click().waitVD()
				cy.get('a').contains('サンプルセット').click().waitVD()
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/checkbox/confirm.php')
			cy.get('button').contains('戻る').should('be.visible')
			cy.get('button').contains('送信する').should('be.visible')
		})
	})

	describe('【要素テスト：好きな色１】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="colors_A"]').contains('好きな色を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('何か選択していればエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_A"]').check('紫').waitVD()
				cy.get('[data-vd-error="colors_A"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('複数選択してもエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_A"]').check('紫').waitVD()
				cy.get('input[name="colors_A"]').check('未回答').waitVD()
				cy.get('[data-vd-error="colors_A"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('複数選択しても確認画面では最後の要素しか渡らない', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_A"]').check('紫').waitVD()
				cy.get('input[name="colors_A"]').check('未回答').waitVD()
				cy.get('input[name="colors_B[]"]').check('赤').waitVD() // 確認画面へいくのに適当に選択
				cy.get('[data-vd-error="colors_A"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/checkbox/confirm.php');
			// そして戻ると１つのみの選択になってる
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
			// "未回答"にだけチェック入ってる状態かどうか
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_A"][value="紫"]').should('not.checked');
				cy.get('input[name="colors_A"][value="未回答"]').should('be.checked');
			})
		})
	})

	describe('【要素テスト：好きな色２】', () =>
	{
		it('未選択状態ならエラーメッセージ出る', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('button').contains('確認する').click().waitVD()
				cy.get('[data-vd-error="colors_B"]').contains('好きな色を１つ以上選択してください。').should('be.visible')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('何か選択していればエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_B[]"]').check('紫').waitVD()
				cy.get('[data-vd-error="colors_B"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('複数選択してもエラーメッセージ出ない', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_B[]"]').check('紫').waitVD()
				cy.get('input[name="colors_B[]"]').check('未回答').waitVD()
				cy.get('[data-vd-error="colors_B"]').should('be.empty')
			})
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
		})
		it('複数選択して確認画面→戻っても選択状態が戻る', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_A"]').check('赤').waitVD() // 確認画面へいくのに適当に選択
				cy.get('input[name="colors_B[]"]').check('紫').waitVD()
				cy.get('input[name="colors_B[]"]').check('その他').waitVD()
				cy.get('[data-vd-error="colors_B"]').should('be.empty')
				cy.get('button').contains('確認する').click().waitVD()
			})
			cy.url().should('be.include', '/forms/checkbox/confirm.php');
			cy.get('button').contains('戻る').click().waitVD()
			cy.url().should('not.include', '/forms/checkbox/confirm.php');
			cy.get('form#checkbox').within(() => {
				cy.get('input[name="colors_B[]"][value="紫"]').should('be.checked');
				cy.get('input[name="colors_B[]"][value="その他"]').should('be.checked');
			})
		})
		it('「未回答」を選択するとその他の選択は外れる', () => {
			cy.visit('https://localhost')
			cy.get('form#checkbox').within(() => {
				// まず「未回答」以外をすべてチェック
				cy.get('input[name="colors_B[]"]').check('赤').waitVD()
				cy.get('input[name="colors_B[]"]').check('青').waitVD()
				cy.get('input[name="colors_B[]"]').check('黄').waitVD()
				cy.get('input[name="colors_B[]"]').check('紫').waitVD()
				cy.get('input[name="colors_B[]"]').check('その他').waitVD()
				cy.get('input[name="colors_B[]"][value="赤"]').should('be.checked');
				cy.get('input[name="colors_B[]"][value="青"]').should('be.checked');
				cy.get('input[name="colors_B[]"][value="黄"]').should('be.checked');
				cy.get('input[name="colors_B[]"][value="紫"]').should('be.checked');
				cy.get('input[name="colors_B[]"][value="その他"]').should('be.checked');
				// 次に「未回答」をチェックして、他のチェックが外れることを確認
				cy.get('input[name="colors_B[]"]').check('未回答').waitVD()
				cy.get('input[name="colors_B[]"][value="赤"]').should('not.checked');
				cy.get('input[name="colors_B[]"][value="青"]').should('not.checked');
				cy.get('input[name="colors_B[]"][value="黄"]').should('not.checked');
				cy.get('input[name="colors_B[]"][value="紫"]').should('not.checked');
				cy.get('input[name="colors_B[]"][value="その他"]').should('not.checked');
			})
		})
	})
})
