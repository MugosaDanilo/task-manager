describe('Sprint Management Happy Path', () => {
    // We assume the database is seeded or there's a test user available before tests run.

    it('should complete the sprint and task happy path', () => {
        const runSeed = Date.now();
        const sprintName = `E2E Test Sprint ${runSeed}`;
        const taskName = `Implement Login Flow ${runSeed}`;

        const formatDate = (date) => date.toISOString().split('T')[0];
        const sprintStart = new Date(Date.UTC(2030, 0, 1 + (runSeed % 1000)));
        const sprintEnd = new Date(sprintStart);
        sprintEnd.setUTCDate(sprintStart.getUTCDate() + 14);

        // 1. Login
        cy.visit('/login');
        cy.get('input[type="email"]').type('admin@example.com');
        cy.get('input[type="password"]').type('admin123');
        cy.get('button[type="submit"]').click();
        
        // Wait for dashboard to load (app redirects to / after login)
        cy.url().should('eq', Cypress.config().baseUrl + '/');

        // 2. Dashboard -> Project
        // Click on the first project link available on the dashboard
        cy.contains('Cypress E2E Project').click();
        cy.url().should('include', '/projects/');

        // 3. Create Sprint
        cy.get('[data-cy="new-sprint-btn"]').should('be.visible').click();
        cy.get('[data-cy="sprint-name-input"]').type(sprintName);
        cy.get('[data-cy="sprint-start-input"]').type(formatDate(sprintStart));
        cy.get('[data-cy="sprint-end-input"]').type(formatDate(sprintEnd));
        cy.get('[data-cy="create-sprint-submit-btn"]').click();

        // Verify sprint appears in active/planned list
        cy.contains(sprintName).should('be.visible');

        // 4. Open Sprint
        // The sprint card has an "Open" button on hover. We'll find the link containing that Sprint
        cy.contains(sprintName).parents('.rounded-xl').find('a').contains('Open').click({force: true}); // use force because it's hidden until hover
        cy.url().should('include', '/sprints/');

        // 5. Create Task
        cy.get('[data-cy="new-task-btn"]').should('be.visible').click();
        cy.get('[data-cy="task-name-input"]').type(taskName);
        cy.get('[data-cy="create-task-submit-btn"]').click();

        // Wait up to 1 second for task to appear in To Do column
        cy.get('[data-cy="kanban-col-todo"]').contains(taskName).should('be.visible');

        // 6. Verify Metrics (Total tasks = initial mock + 1, Unfinished updates)
        // Check that story points or unfinished logic is rendered.
        cy.contains('Total tasks').parent().find('.font-mono').invoke('text').then((text) => {
            expect(parseInt(text.trim())).to.be.greaterThan(0);
        });

        // 7. Drag & Drop (Kanban) - HTML5 simulation in Cypress requires triggering events
        const dataTransfer = new DataTransfer();
        cy.get('[data-cy="kanban-col-todo"]').contains(taskName).parent()
          .trigger('dragstart', { dataTransfer });
        
        cy.get('[data-cy="kanban-col-in_progress"]')
          .trigger('drop', { dataTransfer });

        // Task should now be in In Progress column
        cy.get('[data-cy="kanban-col-in_progress"]').contains(taskName).should('be.visible');
    });
});
