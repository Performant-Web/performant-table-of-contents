import { expect, type Browser } from '@playwright/test';
import { test } from '@wordpress/e2e-test-utils-playwright';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';
import { clearDebugLog, forgetOurOptions, ourLogLines, readDebugLog, testsCli, wpCli } from '../utils/debug-log';
import { mainFlow, OUR_SCREEN, setPluginStatus } from '../utils/main-flow';

// Org pain suite, lifecycle (QUALITY §3 and §3.1, SPEC §8 F8 and §14): activate → the main flow → deactivate →
// uninstall, with nothing of ours in debug.log and, after uninstall, nothing with our prefix left
// (tests/e2e/fixtures/leftovers.php). After deactivation no list prints, the heading ids written while
// active stay, and `[perftoc]` shows as text. Uninstall runs uninstall.php through WP-CLI with --skip-delete:
// the plugin's folder is this checkout, which deleting would remove. A second run ticks "Keep data when
// the plugin is deleted" and expects exactly the stored rows to remain.
function leftovers(): string[] {
	return JSON.parse( testsCli( 'wp eval-file wp-content/plugins/performant-table-of-contents/tests/e2e/fixtures/leftovers.php' ) );
}

const HEADINGS =
	'<!-- wp:heading --><h2 class="wp-block-heading">First part</h2><!-- /wp:heading -->' +
	'<!-- wp:heading --><h2 class="wp-block-heading">Second part</h2><!-- /wp:heading -->' +
	'<!-- wp:heading --><h2 class="wp-block-heading">Third part</h2><!-- /wp:heading -->';

type Posted = { link: string; ids: string[] };

/** The front end as a logged-out visitor sees it: whether our list prints, the h2 ids, and the body text. */
async function visit( browser: Browser, link: string ): Promise< { lists: number; ids: string[]; text: string } > {
	const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
	const page = await context.newPage();
	await page.goto( link );
	const lists = await page.locator( '.perftoc' ).count();
	const ids = await page
		.locator( 'h2' )
		.filter( { hasText: /^(First|Second|Third) part$/ } )
		.evaluateAll( ( headings ) => headings.map( ( heading ) => heading.id ) );
	const text = await page.locator( 'body' ).innerText();
	await context.close();
	return { lists, ids, text };
}

/** The id each of our h2 headings has in the saved content, '' where none was written. */
async function writtenIds( requestUtils: RequestUtils, id: number ): Promise< string[] > {
	const post = ( await requestUtils.rest( { path: `/wp/v2/posts/${ id }`, params: { context: 'edit' } } ) ) as { content: { raw: string } };
	return Array.from( post.content.raw.matchAll( /<h2\b([^>]*)>/g ), ( match ) => /\sid="([^"]*)"/.exec( match[ 1 ] )?.[ 1 ] ?? '' );
}

/**
 * One post with the block and one with the shortcode, each showing our list. IdWriter writes the block
 * post's ids at save; the shortcode post's type isn't ticked, so its ids are added at view time only (SPEC §15 Q1).
 */
async function createListPosts( browser: Browser, requestUtils: RequestUtils ): Promise< Posted[] > {
	const contents = [
		'<!-- wp:performant-table-of-contents/toc /-->' + HEADINGS,
		'<!-- wp:paragraph --><p>[perftoc]</p><!-- /wp:paragraph -->' + HEADINGS,
	];
	const posted: Posted[] = [];
	for ( const [ index, content ] of contents.entries() ) {
		const post = await requestUtils.createPost( { title: `Lifecycle ${ index }`, status: 'publish', content } );
		const seen = await visit( browser, post.link );
		expect( seen.lists, 'our list prints while active' ).toBe( 1 );
		const ids = await writtenIds( requestUtils, Number( post.id ) );
		expect( ids ).toHaveLength( 3 );
		if ( 0 === index ) {
			expect( ids, 'IdWriter wrote the block post\'s ids at save' ).toEqual( seen.ids );
			expect( ids.every( ( id ) => id !== '' ) ).toBe( true );
		}
		posted.push( { link: post.link, ids } );
	}
	return posted;
}

test.describe( 'Org pain suite: lifecycle', () => {
	test.describe.configure( { mode: 'serial', timeout: 300_000 } );

	test.afterAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.deleteAllPages();
		await requestUtils.deleteAllPosts();
		forgetOurOptions();
		await setPluginStatus( requestUtils, 'inactive' );
		await setPluginStatus( requestUtils, 'active' ); // A first activation again: the defaults, as before the spec.
	} );

	test( 'activate, use, deactivate and uninstall leaves nothing behind', async ( { browser, page, admin, editor, requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		clearDebugLog();
		await mainFlow( { browser, page, admin, editor, requestUtils } );
		const posted = await createListPosts( browser, requestUtils );

		await setPluginStatus( requestUtils, 'inactive' );
		for ( const [ index, post ] of posted.entries() ) {
			const seen = await visit( browser, post.link );
			expect( seen.lists, 'no list prints once deactivated (F8)' ).toBe( 0 );
			expect( seen.ids, 'heading ids written while active stay (F8)' ).toEqual( post.ids );
			if ( 1 === index ) {
				expect( seen.text, 'the shortcode shows as text (SPEC §14)' ).toContain( '[perftoc]' );
			}
		}

		expect( wpCli( 'plugin uninstall performant-table-of-contents --skip-delete' ) ).toContain( 'Success' );

		expect( ourLogLines( readDebugLog() ), 'debug.log lines from our files' ).toEqual( [] );
		expect( leftovers(), 'nothing with our prefix after uninstall (QUALITY §3.1)' ).toEqual( [] );
	} );

	test( 'uninstall with keep data ticked keeps exactly what we store', async ( { page, requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		clearDebugLog();
		await page.goto( OUR_SCREEN ?? '' );
		await page.getByRole( 'checkbox', { name: 'Keep data when the plugin is deleted' } ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();

		const post = await requestUtils.createPost( { title: 'Lifecycle opt-out', status: 'publish', content: HEADINGS } );
		wpCli( `post meta update ${ Number( post.id ) } _perftoc_off 1` );

		await setPluginStatus( requestUtils, 'inactive' );
		expect( wpCli( 'plugin uninstall performant-table-of-contents --skip-delete' ) ).toContain( 'Success' );

		expect( ourLogLines( readDebugLog() ), 'debug.log lines from our files' ).toEqual( [] );
		// perftoc_db_version is our version marker, kept with the settings (lead, 2026-12-27).
		expect( leftovers(), 'only the stored rows remain with keep data (QUALITY §3.1)' ).toEqual( [
			'option:perftoc_db_version',
			'option:perftoc_settings',
			'postmeta:_perftoc_off',
		] );
	} );
} );
