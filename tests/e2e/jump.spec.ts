import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { createTocPost, saveScrollSettings } from './utils/toc-post';

const HEADER = 80;

test.describe( 'Jump links (SPEC F5)', () => {
	test.afterEach( async ( { page, requestUtils } ) => {
		await requestUtils.deleteAllPosts();
		await saveScrollSettings( page, HEADER, false );
	} );

	test( 'a jump lands below a sticky header', async ( { page, requestUtils } ) => {
		await saveScrollSettings( page, 0, false );
		const post = await createTocPost( requestUtils, {}, 10 );
		await page.goto( post.link );
		// Test-only stand-in for a theme's sticky header.
		await page.addStyleTag( { content: `body::before{content:"";position:fixed;top:0;left:0;right:0;height:${ HEADER }px;background:#ccc;z-index:99999}` } );

		await page.locator( 'nav.perftoc a[href="#section-8"]' ).click();
		await expect( page ).toHaveURL( /#section-8$/ );
		await expect
			.poll( async () => ( await page.locator( '#section-8' ).boundingBox() )?.y ?? -1 )
			.toBeGreaterThanOrEqual( HEADER );
	} );

	test( 'smooth scrolling honours reduced motion', async ( { page, requestUtils } ) => {
		await saveScrollSettings( page, 0, true );
		const post = await createTocPost( requestUtils, {}, 3 );
		const behavior = () => page.evaluate( () => getComputedStyle( document.documentElement ).scrollBehavior );

		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await page.goto( post.link );
		expect( await behavior() ).toBe( 'smooth' );

		await page.emulateMedia( { reducedMotion: 'reduce' } );
		expect( await behavior() ).toBe( 'auto' );
	} );
} );
