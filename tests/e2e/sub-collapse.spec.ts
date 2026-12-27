import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { createNestedTocPost } from './utils/toc-post';

async function tabTo( page: Page, target: ReturnType< Page[ 'locator' ] > ) {
	for ( let i = 0; i < 60; i++ ) {
		await page.keyboard.press( 'Tab' );
		if ( await target.evaluate( ( el ) => el === document.activeElement ) ) {
			return;
		}
	}
	throw new Error( 'tabTo: target never focused after 60 presses' );
}

test.describe( 'Collapsible sub-headings without script (SPEC F9)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'the keyboard opens and closes a closed sub-list and the link still works', async ( { browser, requestUtils } ) => {
		const post = await createNestedTocPost( requestUtils, { subHeadings: 'closed' } );
		const context = await browser.newContext( { javaScriptEnabled: false, storageState: { cookies: [], origins: [] } } );
		const page = await context.newPage();
		await page.goto( post.link );

		const nav = page.locator( 'nav.perftoc' );
		const link = nav.getByRole( 'link', { name: 'Setup', exact: true } );
		const summary = nav.locator( 'details.perftoc-sub > summary' );
		await expect( summary ).toHaveAccessibleName( 'Sections under Setup' );
		const sub = nav.locator( 'details.perftoc-sub' );
		await expect( sub ).not.toHaveAttribute( 'open', /.*/ );
		await expect( nav.getByRole( 'link', { name: 'Install' } ) ).toBeHidden();

		await tabTo( page, link );
		await expect( link ).toBeFocused();
		await page.keyboard.press( 'Tab' );
		await expect( summary ).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( nav.getByRole( 'link', { name: 'Install' } ) ).toBeVisible();
		await page.keyboard.press( 'Space' );
		await expect( nav.getByRole( 'link', { name: 'Install' } ) ).toBeHidden();

		await link.click();
		await expect( page ).toHaveURL( /#setup$/ );
		await context.close();
	} );

	test( 'a deep link to a heading under a closed sub-list shows the heading', async ( { page, requestUtils } ) => {
		const post = await createNestedTocPost( requestUtils, { subHeadings: 'closed' } );
		await page.goto( `${ post.link }#install` );
		await expect( page.getByRole( 'heading', { name: 'Install', level: 3 } ) ).toBeInViewport();
		await expect( page.locator( 'nav.perftoc details details' ) ).not.toHaveAttribute( 'open', /.*/ );
	} );

	test( 'opening the outer list leaves the sub-list closed', async ( { page, requestUtils } ) => {
		const post = await createNestedTocPost( requestUtils, { collapsed: true, subHeadings: 'closed' } );
		await page.goto( post.link );
		const outer = page.locator( 'nav.perftoc > details' );
		await outer.locator( '> summary' ).click();
		await expect( outer ).toHaveAttribute( 'open', /.*/ );
		await expect( outer.locator( 'details' ) ).not.toHaveAttribute( 'open', /.*/ );
	} );
} );
