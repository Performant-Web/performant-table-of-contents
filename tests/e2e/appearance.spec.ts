import { test, expect, type Page } from '@wordpress/e2e-test-utils-playwright';
import { perfHarness, perfSamples, wpCli } from './utils/debug-log';
import { createTocPost } from './utils/toc-post';

// Design options (SPEC F11) through Settings → Table of Contents to the front end, and the v0.2 budget
// lines of SPEC §10: +0 queries and no script on a list page, nothing of ours on pages with no list.
const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';
const OPTION = 'perftoc_settings';
const PLUGIN = 'performant-table-of-contents/performant-table-of-contents';
const EDITOR = 'perftoc-e2e-editor';
const EDITOR_PASS = 'Editor-pass-1';
const REFUSAL = 'Sorry, you are not allowed to access this page.';
const LOADS = 10;

// Every v0.2 option set: the six design options, keep in view, and sub-headings closed to start.
const ALL_V02 = {
	sub_headings: 'closed',
	sticky: true,
	text_color: '#222222',
	link_color: '#0a5ca8',
	background_color: '#f5f5f5',
	border_color: '#cccccc',
	max_width: '640px',
	font_size: '1rem',
};

// The same keys at their defaults: stored the same way, so both runs read the one option alike.
const DEFAULTS_V02 = {
	sub_headings: 'off',
	sticky: false,
	text_color: '',
	link_color: '',
	background_color: '',
	border_color: '',
	max_width: '',
	font_size: '',
};

function saveOption( value: Record< string, unknown > ): void {
	// The values are the spec's own constants; the JSON has no single quote. Autoload off, as the plugin stores it.
	wpCli( `option update ${ OPTION } '${ JSON.stringify( value ) }' --format=json --autoload=no` );
}

function median( values: number[] ): number {
	const sorted = [ ...values ].sort( ( a, b ) => a - b );
	const middle = Math.floor( sorted.length / 2 );
	return sorted.length % 2 ? sorted[ middle ] : ( sorted[ middle - 1 ] + sorted[ middle ] ) / 2;
}

async function ourScripts( page: Page ): Promise< string[] > {
	return page.locator( 'script' ).evaluateAll( ( nodes ) =>
		nodes
			.map( ( n ) => `${ n.id } ${ ( n as HTMLScriptElement ).src }` )
			.filter( ( s ) => /perftoc|performant-table-of-contents/.test( s ) )
	);
}

test.describe( 'Appearance (SPEC F11) and the v0.2 budget lines', () => {
	let editorId: number | undefined;

	test.afterEach( async ( { requestUtils } ) => {
		// No stored value means the defaults, as before the spec.
		wpCli( `option delete ${ OPTION }` );
		if ( editorId !== undefined ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/users/${ editorId }`, params: { force: true, reassign: 1 } } );
			editorId = undefined;
		}
		await requestUtils.deleteAllPosts();
	} );

	test.afterAll( async ( { requestUtils } ) => {
		perfHarness( 'off' );
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
	} );

	test( 'the link colour reaches the list only; refused values never reach the page', async ( { page, requestUtils } ) => {
		wpCli( `option delete ${ OPTION }` );
		const post = await requestUtils.createPost( {
			title: `Perftoc spec ${ Date.now() }`,
			status: 'publish',
			content:
				'<!-- wp:performant-table-of-contents/toc /-->' +
				'<!-- wp:paragraph --><p class="perftoc-e2e-outside">An <a href="https://example.com/">ordinary link</a>.</p><!-- /wp:paragraph -->' +
				[ 'One', 'Two', 'Three' ].map( ( t ) => `<!-- wp:heading --><h2 class="wp-block-heading">${ t }</h2><!-- /wp:heading -->` ).join( '' ),
		} );
		const outside = page.locator( '.perftoc-e2e-outside a' );
		const colour = ( l: ReturnType< Page[ 'locator' ] > ) => l.evaluate( ( el ) => getComputedStyle( el ).color );

		await page.goto( post.link );
		const before = await colour( outside );

		await page.goto( SCREEN );
		await page.getByLabel( 'Link colour' ).fill( '#0a5ca8' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();

		await page.goto( post.link );
		await expect( page.locator( 'nav.perftoc a' ).first() ).toHaveCSS( 'color', 'rgb(10, 92, 168)' );
		expect( await colour( outside ), 'the paragraph link keeps its colour' ).toBe( before );

		await page.goto( SCREEN );
		await page.getByLabel( 'Background colour' ).fill( 'url(x)' );
		await page.getByLabel( 'Maximum width' ).fill( '</style><script>x</script>' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		const notice = page.locator( '.notice-warning', { hasText: 'Some values were corrected' } );
		await expect( notice ).toContainText( 'Background colour' );
		await expect( notice ).toContainText( 'Maximum width' );

		await page.goto( post.link );
		await expect( page.locator( 'nav.perftoc' ) ).toBeVisible();
		const html = await page.content();
		expect( html ).not.toContain( 'url(x)' );
		expect( html ).not.toContain( '<script>x' );
	} );

	test( 'an editor is refused the screen and nothing is saved', async ( { browser, requestUtils } ) => {
		saveOption( { link_color: '#0a5ca8' } );
		// A leftover from a run that died would block the create, so remove it first.
		wpCli( `user delete ${ EDITOR } --yes` );
		const user = ( await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users',
			data: { username: EDITOR, email: `${ EDITOR }@example.com`, password: EDITOR_PASS, roles: [ 'editor' ] },
		} ) ) as { id: number };
		editorId = user.id;

		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const editor = await context.newPage();
		// Straight from the login form to our screen: the editor's dashboard is not part of the check.
		await editor.goto( `/wp-login.php?redirect_to=${ encodeURIComponent( SCREEN ) }` );
		await editor.locator( '#user_login' ).fill( EDITOR );
		await editor.locator( '#user_pass' ).fill( EDITOR_PASS );
		await editor.locator( '#wp-submit' ).click();
		await expect( editor.getByText( REFUSAL ) ).toBeVisible();
		await expect( editor.locator( 'form input[name^="perftoc"]' ) ).toHaveCount( 0 );
		await context.close();

		expect( wpCli( `option pluck ${ OPTION } link_color` ).trim() ).toBe( '#0a5ca8' );
	} );

	test( 'every v0.2 option on adds no query and no script to a list page', async ( { page, requestUtils, baseURL } ) => {
		test.setTimeout( 300_000 );
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		const post = await createTocPost( requestUtils, {}, 10 );
		const path = new URL( post.link ).pathname + new URL( post.link ).search;
		perfHarness( 'on' );

		const queries: Record< string, number[] > = {};
		for ( const [ state, value ] of [ [ 'defaults', DEFAULTS_V02 ], [ 'all on', ALL_V02 ] ] as const ) {
			saveOption( value );
			await fetch( new URL( path, baseURL ) ); // warm-up
			perfSamples();
			for ( let i = 0; i < LOADS; i++ ) {
				await fetch( new URL( path, baseURL ), { headers: { 'X-Perftoc-Perf': '1' } } );
			}
			const rows = perfSamples()[ path ] ?? [];
			expect( rows.length, `samples with ${ state }` ).toBeGreaterThan( 0 );
			queries[ state ] = rows.map( ( row ) => row.queries );
		}
		perfHarness( 'off' );

		expect( median( queries[ 'all on' ] ), `median queries, all on vs defaults: ${ JSON.stringify( queries ) }` ).toBe(
			median( queries.defaults )
		);

		await page.goto( post.link );
		await expect( page.locator( 'nav.perftoc' ) ).toBeVisible();
		await expect( page.locator( 'style[data-perftoc-style]' ) ).toHaveCount( 1 );
		expect( await ourScripts( page ), 'no script of ours on the page' ).toEqual( [] );
	} );

	test( 'home, category archive, search and feed get no list and no style of ours', async ( { page, requestUtils } ) => {
		saveOption( { ...ALL_V02, post_types: [ 'post' ] } );
		// No block by hand (SPEC §6 rule 1 allows one wherever it is shown): only auto-insert could print.
		const post = await requestUtils.createPost( {
			title: `Perftoc spec ${ Date.now() }`,
			status: 'publish',
			content: [ 'One', 'Two', 'Three', 'Four' ]
				.map( ( t ) => `<!-- wp:heading --><h2 class="wp-block-heading">Section ${ t }</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Text.</p><!-- /wp:paragraph -->` )
				.join( '' ),
		} );

		// Auto-insert is on: the post itself gets the list and our style.
		await page.goto( post.link );
		await expect( page.locator( 'nav.perftoc' ) ).toHaveCount( 1 );
		await expect( page.locator( 'style[data-perftoc-style]' ) ).toHaveCount( 1 );

		for ( const url of [ '/', '/?cat=1', '/?s=Section' ] ) {
			await page.goto( url );
			await expect( page.locator( 'nav.perftoc' ), url ).toHaveCount( 0 );
			await expect( page.locator( 'style[data-perftoc-style]' ), url ).toHaveCount( 0 );
		}

		const feed = await page.request.get( '/?feed=rss2' );
		expect( feed.ok() ).toBe( true );
		const xml = await feed.text();
		expect( xml, 'the feed has our post' ).toContain( 'Perftoc spec' );
		// The feed carries post HTML raw (CDATA) or encoded (&quot;): neither form of our list or style.
		expect( xml ).not.toMatch( /class=(?:"|&quot;|&#034;)perftoc/ );
		expect( xml ).not.toContain( 'data-perftoc-style' );
	} );
} );
