import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';
import { createTocPost, saveScrollSettings } from './utils/toc-post';

const OPTION = 'perftoc_settings';
const BLOCK = '<!-- wp:performant-table-of-contents/toc { "sticky": true } /-->';

test.describe( 'Sticky list (SPEC F10)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		wpCli( `option delete ${ OPTION }` );
		await requestUtils.deleteAllPosts();
	} );

	test( 'the list sticks at the offset and adds no script', async ( { page, requestUtils } ) => {
		await saveScrollSettings( page, 80, false );
		const post = await createTocPost( requestUtils, { sticky: true }, 10 );
		await page.goto( post.link );

		await page.getByRole( 'heading', { name: 'Section 5', level: 2 } ).scrollIntoViewIfNeeded();
		const nav = page.locator( 'nav.perftoc' );
		await expect( nav ).toHaveCSS( 'position', 'sticky' );
		await expect.poll( async () => ( await nav.boundingBox() )?.y ?? -1 ).toBeGreaterThanOrEqual( 79 );
		await expect.poll( async () => ( await nav.boundingBox() )?.y ?? -1 ).toBeLessThanOrEqual( 81 );

		const scripts = await page.locator( 'script' ).evaluateAll( ( nodes ) =>
			nodes.map( ( n ) => `${ n.id } ${ ( n as HTMLScriptElement ).src }` ).filter( ( s ) => /perftoc|performant-table-of-contents/.test( s ) )
		);
		expect( scripts, 'no script of ours on the page' ).toEqual( [] );
	} );

	test( 'only the first of two lists is sticky', async ( { page, requestUtils } ) => {
		const post = await requestUtils.createPost( {
			title: `Perftoc spec ${ Date.now() }`,
			status: 'publish',
			content:
				BLOCK + BLOCK +
				'<!-- wp:heading --><h2 class="wp-block-heading">One</h2><!-- /wp:heading -->' +
				'<!-- wp:heading --><h2 class="wp-block-heading">Two</h2><!-- /wp:heading -->',
		} );
		await page.goto( post.link );
		const navs = page.locator( 'nav.perftoc' );
		await expect( navs ).toHaveCount( 2 );
		await expect( navs.nth( 0 ) ).toHaveCSS( 'position', 'sticky' );
		await expect( navs.nth( 1 ) ).not.toHaveCSS( 'position', 'sticky' );
	} );
} );
