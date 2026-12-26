import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';
const OPTION = 'perftoc_settings';
const SUBSCRIBER = 'perftoc-e2e-subscriber';
const SUBSCRIBER_PASS = 'Subscriber-pass-1';
const REFUSAL = 'Sorry, you are not allowed to access this page.';

test.describe( 'Settings screen', () => {
	let subscriberId: number | undefined;

	test.afterEach( async ( { requestUtils } ) => {
		// Put the option back as it was before the spec: no stored value means the defaults.
		wpCli( `option delete ${ OPTION }` );
		if ( subscriberId !== undefined ) {
			await requestUtils.rest( {
				method: 'DELETE',
				path: `/wp/v2/users/${ subscriberId }`,
				params: { force: true, reassign: 1 },
			} );
			subscriberId = undefined;
		}
	} );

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

	test( 'a subscriber is refused the screen', async ( { browser, requestUtils } ) => {
		// A leftover from a run that died would block the create, so remove it first.
		wpCli( `user delete ${ SUBSCRIBER } --yes` );
		const user = ( await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users',
			data: {
				username: SUBSCRIBER,
				email: `${ SUBSCRIBER }@example.com`,
				password: SUBSCRIBER_PASS,
				roles: [ 'subscriber' ],
			},
		} ) ) as { id: number };
		subscriberId = user.id;

		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const sub = await context.newPage();
		await sub.goto( '/wp-login.php' );
		await sub.locator( '#user_login' ).fill( SUBSCRIBER );
		await sub.locator( '#user_pass' ).fill( SUBSCRIBER_PASS );
		await sub.locator( '#wp-submit' ).click();
		await expect( sub.locator( '#wpadminbar' ) ).toBeAttached();

		await sub.goto( SCREEN );
		await expect( sub.getByText( REFUSAL ) ).toBeVisible();
		await expect( sub.locator( 'form input[name^="perftoc"]' ) ).toHaveCount( 0 );
		await context.close();
	} );
} );
