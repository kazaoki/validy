// ***********************************************
// This example commands.js shows you how to
// create various custom commands and overwrite
// existing commands.
//
// For more comprehensive examples of custom
// commands please read more here:
// https://on.cypress.io/custom-commands
// ***********************************************
//
//
// -- This is a parent command --
// Cypress.Commands.add('login', (email, password) => { ... })
//
//
// -- This is a child command --
// Cypress.Commands.add('drag', { prevSubject: 'element'}, (subject, options) => { ... })
//
//
// -- This is a dual command --
// Cypress.Commands.add('dismiss', { prevSubject: 'optional'}, (subject, options) => { ... })
//
//
// -- This will overwrite an existing command --
// Cypress.Commands.overwrite('visit', (originalFn, url, options) => { ... })






// cypress/support/commands.js

// バリデーション完了を待つ
Cypress.Commands.add('waitVD', { prevSubject: true }, (subject, ms=0)=>{
	cy.wait(ms); // 次のタイミングまで待ち
	cy.root().should($el => expect($el.hasClass('vd-valid')||($el.find('.vd-valid').length > 0)).to.be.false) // vd-valid クラスが無くなるまで待つ
	return cy.wrap(subject);
});
