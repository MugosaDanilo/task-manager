describe('User Management Happy Path', () => {
  it('should allow an admin to create a new user', () => {
    // ── 1. Login as admin ─────────────────────────────────────────────────
    cy.visit('/login');
    cy.get('input[type="email"]').type('admin@example.com');
    cy.get('input[type="password"]').type('admin123');
    cy.get('button[type="submit"]').click();

    // Wait for dashboard (app redirects to / after login)
    cy.url().should('eq', Cypress.config().baseUrl + '/');

    // ── 2. Navigate to User Management ───────────────────────────────────
    cy.contains('a', 'Users').click();
    cy.url().should('include', '/users/create');
    cy.contains('h1', 'User management').should('be.visible');

    // ── 3. Open the "New user" modal ─────────────────────────────────────
    cy.contains('button', 'New user').click();

    // Modal should be visible
    cy.contains('h3', 'New user').should('be.visible');

    // ── 4. Fill the form ─────────────────────────────────────────────────
    const timestamp = Date.now();
    const testEmail = `cypressuser_${timestamp}@example.com`;

    cy.contains('label', 'Name')
      .next('input')
      .type('Cypress Test User');

    cy.contains('label', 'Email')
      .next('input')
      .type(testEmail);

    cy.contains('label', 'Role')
      .next('select')
      .select('user');

    cy.contains('label', 'Password')
      .next('input')
      .type('Password123!');

    cy.contains('label', 'Confirm password')
      .next('input')
      .type('Password123!');

    // ── 5. Submit ─────────────────────────────────────────────────────────
    cy.contains('button[type="submit"]', 'Create user').click();

    // ── 6. Verify success flash message ──────────────────────────────────
    // Modal closes and page reloads with flash status
    cy.contains('User created successfully.').should('be.visible');

    // ── 7. Verify the new user appears in the table ───────────────────────
    cy.contains('td', 'Cypress Test User').should('be.visible');
    cy.contains('td', testEmail).should('be.visible');
  });
});
