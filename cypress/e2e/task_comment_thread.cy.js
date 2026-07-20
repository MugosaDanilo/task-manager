describe('Task Comment Thread', () => {
    it('allows a user to post, edit, and delete a comment', () => {
        const runSeed = Date.now();
        const sprintName = `Comment Thread Sprint ${runSeed}`;
        const taskName = `Comment Feature Task ${runSeed}`;
        const originalComment = `This is a test comment from Cypress ${runSeed}`;
        const editedComment = `This is the edited test comment from Cypress ${runSeed}`;

        const formatDate = (date) => date.toISOString().split('T')[0];
        const sprintStart = new Date(Date.UTC(2030, 0, 1 + (runSeed % 1000)));
        const sprintEnd = new Date(sprintStart);
        sprintEnd.setUTCDate(sprintStart.getUTCDate() + 14);

        // 1. Login
        cy.visit('/login');
        cy.get('input[type="email"]').type('admin@example.com');
        cy.get('input[type="password"]').type('admin123');
        cy.get('button[type="submit"]').click();
        
        cy.url().should('eq', Cypress.config().baseUrl + '/');

        // 2. Dashboard -> Project
        cy.contains('Cypress E2E Project').click();
        cy.url().should('include', '/projects/');

        // 3. Create a Sprint
        cy.get('[data-cy="new-sprint-btn"]').should('be.visible').click();
        cy.get('[data-cy="sprint-name-input"]').type(sprintName);
        cy.get('[data-cy="sprint-start-input"]').type(formatDate(sprintStart));
        cy.get('[data-cy="sprint-end-input"]').type(formatDate(sprintEnd));
        cy.get('[data-cy="create-sprint-submit-btn"]').click();

        cy.contains(sprintName).should('be.visible');
        cy.contains(sprintName).parents('.rounded-xl').find('a').contains('Open').click({force: true});
        cy.url().should('include', '/sprints/');

        // 4. Create a Task
        cy.get('[data-cy="new-task-btn"]').should('be.visible').click();
        cy.get('[data-cy="task-name-input"]').type(taskName);
        cy.get('[data-cy="create-task-submit-btn"]').click();

        cy.get('[data-cy="kanban-col-todo"]').contains(taskName).should('be.visible');

        // 5. Open the Task Modal
        cy.get('[data-cy="kanban-col-todo"]').contains(taskName).click();

        // Wait for modal to be fully visible
        cy.contains('Discussion').should('be.visible');

        // 6. Post a comment
        cy.get('[data-cy="task-comment-thread"]').within(() => {
            cy.get('[data-cy="comment-composer-input"]').type(originalComment);
            cy.get('[data-cy="comment-post-btn"]').click();
        });

        // Verify comment appears
        cy.contains('[data-cy="task-comment-item"]', originalComment).should('be.visible');

        // 7. Edit the comment
        cy.contains('[data-cy="task-comment-item"]', originalComment).within(() => {
            cy.get('[data-cy="comment-edit-btn"]').click({ force: true });
        });
        cy.get('[data-cy="comment-edit-textarea"]').clear().type(editedComment);
        cy.get('[data-cy="comment-save-btn"]').click();

        // Verify comment is updated
        cy.contains('[data-cy="task-comment-item"]', editedComment).should('be.visible');
        cy.contains('[data-cy="task-comment-item"]', editedComment).contains('edited').should('be.visible');

        // 8. Delete the comment
        cy.contains('[data-cy="task-comment-item"]', editedComment).within(() => {
            cy.get('[data-cy="comment-delete-btn"]').click({ force: true });
        });
        cy.contains('[data-cy="task-comment-item"]', editedComment).within(() => {
            cy.get('[data-cy="comment-delete-btn"]').contains('Confirm?').click({ force: true });
        });

        // Verify comment is gone
        cy.contains(editedComment).should('not.exist');
        cy.get('[data-cy="comment-empty-state"]').should('be.visible');
    });
});
