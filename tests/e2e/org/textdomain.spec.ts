import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearDebugLog, readDebugLog, siteLanguage } from '../utils/debug-log';
import { OUR_SCREEN, setPluginStatus } from '../utils/main-flow';
import { createTocPost } from '../utils/toc-post';

// Org pain suite, textdomain (QUALITY §3, #47): in German, the admin, our screen and a single post
// with the block log no "translation loading … triggered too early" notice for our domain: we
// translate nothing before `init`. WordPress loads a domain just in time only when a translation file
// exists, so the spec brings a test-only one (tests/e2e/fixtures/performant-table-of-contents-de_DE.l10n.php);
// our screen's heading in German shows it was used. Untranslatable strings are PHPCS's i18n sniffs' job.
const DOMAIN = 'performant-table-of-contents';

test.describe( 'Org pain suite: text domain', () => {
	let postId = 0;
	let postPath = '/';

	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		const post = await createTocPost( requestUtils, {}, 3 );
		postId = post.id;
		postPath = new URL( post.link ).pathname + new URL( post.link ).search;
		siteLanguage( 'de_DE' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		siteLanguage( 'en_US' );
		await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } );
	} );

	test( 'no early text-domain loading of ours in a non-English locale', async ( { browser, page } ) => {
		clearDebugLog();

		await page.goto( '/wp-admin/index.php' );
		await page.goto( OUR_SCREEN ?? '/wp-admin/' );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Inhaltsverzeichnis' } ), 'our strings are translated' ).toBeVisible();

		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const reader = await visitor.newPage();
		await reader.goto( postPath );
		await expect( reader.locator( 'nav.perftoc' ), 'the post shows its list' ).toBeVisible();
		await visitor.close();

		const early = readDebugLog()
			.split( '\n' )
			.filter( ( line ) => line.includes( '_load_textdomain_just_in_time' ) && line.includes( `<code>${ DOMAIN }</code>` ) );
		expect( early, 'translations of ours loaded before init' ).toEqual( [] );
	} );
} );
