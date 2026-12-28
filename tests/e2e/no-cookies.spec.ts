import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { createTocPost } from './utils/toc-post';
import { OUR_SCREEN, setPluginStatus } from './utils/main-flow';

// Hardening (SPEC §6 rule 6, §13): the privacy-policy text says the plugin "sets no cookies". For
// each page below, the cookie names in its Set-Cookie headers must be the same with the plugin
// active as with it inactive. WordPress's own cookies appear on both sides and cancel out.
// Names only: values change on every request.

/** Names of the cookies a response sets, from its Set-Cookie headers. */
function cookieNames( headers: { name: string; value: string }[] ): string[] {
	return headers
		.filter( ( header ) => header.name.toLowerCase() === 'set-cookie' )
		.map( ( header ) => header.value.split( '=' )[ 0 ].trim() )
		.sort();
}

test.describe( 'Org pain suite: no cookies', () => {
	test.describe.configure( { timeout: 300_000 } );

	let listPath = '';
	let noHeadingsPath = '';
	let postIds: number[] = [];

	test.beforeAll( async ( { requestUtils } ) => {
		const list = await createTocPost( requestUtils, {}, 3 );
		const plain = await requestUtils.createPost( {
			title: 'No cookies, no headings',
			status: 'publish',
			content: '<!-- wp:paragraph --><p>Only a paragraph.</p><!-- /wp:paragraph -->',
		} );
		postIds = [ list.id, plain.id ];
		listPath = new URL( list.link ).pathname;
		noHeadingsPath = new URL( plain.link ).pathname;
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.deleteAllPosts();
	} );

	test( 'the plugin adds no cookie to a front-end page or the Settings screen', async ( { browser, page, requestUtils } ) => {
		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const logoutRequest = visitor.request;
		const pages = [
			{ name: 'post with a list', path: listPath },
			{ name: 'post with no headings', path: noHeadingsPath },
			{ name: 'home page', path: '/' },
		];

		/** Cookie names per front-end page, from logged-out requests. */
		const collect = async (): Promise< Record< string, string[] > > => {
			const names: Record< string, string[] > = {};
			for ( const { name, path } of pages ) {
				const response = await logoutRequest.get( path, { maxRedirects: 0 } );
				names[ name ] = cookieNames( response.headersArray() );
			}
			return names;
		};

		await setPluginStatus( requestUtils, 'inactive' );
		const without = await collect();
		await setPluginStatus( requestUtils, 'active' );
		const withPlugin = await collect();

		for ( const name of Object.keys( without ) ) {
			expect( withPlugin[ name ], `Set-Cookie names on the ${ name } (SPEC §13 "sets no cookies")` ).toEqual( without[ name ] );
		}

		// With the plugin inactive, our screen is not allowed, so it writes no admin cookies; compare it instead with
		// core's General settings screen, which loads the same admin code, with the plugin active.
		const logged = async ( path: string ) => cookieNames( ( await page.request.get( path, { maxRedirects: 0 } ) ).headersArray() );
		expect(
			await logged( OUR_SCREEN ?? '/wp-admin/options-general.php' ),
			'Set-Cookie names on the Settings screen beyond core\'s own (SPEC §13 "sets no cookies")'
		).toEqual( await logged( '/wp-admin/options-general.php' ) );

		await visitor.close();
	} );

	test( 'the list page sets no document.cookie for a logged-out visitor', async ( { browser, requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const visitorPage = await visitor.newPage();
		await visitorPage.goto( listPath, { waitUntil: 'load' } );
		await expect( visitorPage.locator( '.perftoc' ) ).toHaveCount( 1 );
		const cookie = await visitorPage.evaluate( () => document.cookie );
		expect( cookie, 'document.cookie on the list page (SPEC §6 rule 3)' ).toBe( '' );
		await visitor.close();
	} );
} );
