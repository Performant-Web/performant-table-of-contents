import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { mailCalls, mailLogger, runDueCron, wpCli } from '../utils/debug-log';
import { mainFlow, OUR_SCREEN, setPluginStatus } from '../utils/main-flow';
import { createTocPost } from '../utils/toc-post';

// Org pain suite, no-email (QUALITY §3, SPEC §6 rule 6 and §13, #47): SPEC names no email, so the
// allowed list is empty. Activating the plugin, the main flow (log in, edit a page, open our screen),
// a save on our screen, a visitor reading a post with a list and the due cron events make no
// wp_mail() call. The test-only mu-plugin tests/e2e/fixtures/mail-logger.php short-circuits every
// wp_mail() on pre_wp_mail, so nothing is sent, and notes each call with its call stack. None of these
// flows makes core send mail either, so the whole log must stay empty: a mail core sends because of us is caught too.
const OURS = 'plugins/performant-table-of-contents/';
const OPTION = 'perftoc_settings';

test.describe( 'Org pain suite: no email', () => {
	test.describe.configure( { timeout: 300_000 } );

	let postId = 0;

	test.beforeAll( () => {
		wpCli( `option delete ${ OPTION }` );
		mailLogger( 'on' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		mailLogger( 'off' );
		wpCli( `option delete ${ OPTION }` );
		await setPluginStatus( requestUtils, 'active' );
		if ( postId ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } );
		}
		await requestUtils.deleteAllPages();
	} );

	test( 'activation, the main flow, a settings save, a post with a list and cron send no email', async ( { browser, page, admin, editor, requestUtils } ) => {
		await setPluginStatus( requestUtils, 'inactive' );
		mailCalls();

		await setPluginStatus( requestUtils, 'active' );
		await mainFlow( { browser, page, admin, editor, requestUtils } );

		await page.goto( OUR_SCREEN ?? '/wp-admin/' );
		await page.getByLabel( 'Minimum headings' ).fill( '2' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success', { hasText: 'Settings saved.' } ) ).toBeVisible();

		const post = await createTocPost( requestUtils, {}, 3 );
		postId = post.id;
		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const reader = await visitor.newPage();
		await reader.goto( new URL( post.link ).pathname + new URL( post.link ).search );
		await expect( reader.locator( 'nav.perftoc' ), 'the post shows its list' ).toBeVisible();
		await visitor.close();

		runDueCron();

		const calls = mailCalls();
		console.table( calls.map( ( call ) => ( { subject: call.subject, recipients: call.recipients } ) ) );
		const ours = calls.filter( ( call ) => call.callers.some( ( file ) => file.startsWith( OURS ) ) );
		expect( ours, 'wp_mail() calls made from our files (SPEC names none)' ).toEqual( [] );
		expect( calls, 'wp_mail() calls during flows where core sends none either' ).toEqual( [] );
	} );
} );
