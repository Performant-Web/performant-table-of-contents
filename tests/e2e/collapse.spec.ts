import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { createTocPost } from './utils/toc-post';

test.describe( 'Collapsible list without script (SPEC F4)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'a collapsed <details> opens from the keyboard with scripting off', async ( { browser, requestUtils } ) => {
		const post = await createTocPost( requestUtils, { collapsed: true }, 3 );
		const context = await browser.newContext( { javaScriptEnabled: false, storageState: { cookies: [], origins: [] } } );
		const page = await context.newPage();
		await page.goto( post.link );

		const details = page.locator( 'nav.perftoc details' );
		const link = page.locator( 'nav.perftoc a' ).first();
		await expect( details ).not.toHaveAttribute( 'open', /.*/ );
		await expect( link ).toBeHidden();

		// Tab until the summary has focus; the theme may have links before it.
		for ( let i = 0; i < 40; i++ ) {
			await page.keyboard.press( 'Tab' );
			if ( await page.locator( 'nav.perftoc summary' ).evaluate( ( el ) => el === document.activeElement ) ) {
				break;
			}
		}
		await expect( page.locator( 'nav.perftoc summary' ) ).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( details ).toHaveAttribute( 'open', /.*/ );
		await expect( link ).toBeVisible();
		await context.close();
	} );

	test( 'with an empty title the summary is still named "Contents"', async ( { browser, requestUtils } ) => {
		const post = await createTocPost( requestUtils, { title: '' }, 3 );
		const context = await browser.newContext( { javaScriptEnabled: false, storageState: { cookies: [], origins: [] } } );
		const page = await context.newPage();
		await page.goto( post.link );
		await expect( page.locator( 'nav.perftoc' ).getByText( 'Contents', { exact: true } ) ).toHaveCount( 1 );
		await expect( page.locator( 'nav.perftoc summary' ) ).toHaveAccessibleName( 'Contents' );
		await context.close();
	} );
} );
