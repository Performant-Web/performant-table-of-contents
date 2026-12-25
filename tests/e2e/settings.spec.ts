import { test, expect } from '@wordpress/e2e-test-utils-playwright';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';

test.describe( 'Settings screen', () => {
	test( 'an administrator saves and the values stay', async ( { page } ) => {
		await page.goto( SCREEN );
		await page.getByLabel( 'Posts', { exact: true } ).check();
		await page.getByLabel( 'Minimum headings' ).fill( '2' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success', { hasText: 'Settings saved.' } ) ).toBeVisible();

		await page.reload();
		await expect( page.getByLabel( 'Posts', { exact: true } ) ).toBeChecked();
		await expect( page.getByLabel( 'Minimum headings' ) ).toHaveValue( '2' );
	} );

	test( 'a subscriber gets no form', async ( { page, requestUtils, browser } ) => {
		const login = `sub${ Date.now() }`;
		await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users',
			data: { username: login, email: `${ login }@example.com`, password: 'Subscriber-pass-1', roles: [ 'subscriber' ] },
		} );
		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const sub = await context.newPage();
		await sub.goto( '/wp-login.php' );
		await sub.locator( '#user_login' ).fill( login );
		await sub.locator( '#user_pass' ).fill( 'Subscriber-pass-1' );
		await sub.locator( '#wp-submit' ).click();
		await sub.goto( SCREEN );
		await expect( sub.locator( 'form input[name^="perftoc"]' ) ).toHaveCount( 0 );
		await context.close();
		void page;
	} );
} );
