import { expect, type Page } from '@playwright/test';
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';

/** A published post with the block (attributes as JSON) and `count` H2 sections of filler text. */
export async function createTocPost( requestUtils: RequestUtils, attributes: Record< string, unknown >, count = 10 ) {
	let content = `<!-- wp:performant-table-of-contents/toc ${ JSON.stringify( attributes ) } /-->`;
	for ( let i = 1; i <= count; i++ ) {
		content += `<!-- wp:heading --><h2 class="wp-block-heading">Section ${ i }</h2><!-- /wp:heading -->`;
		content += `<!-- wp:paragraph --><p>${ 'Filler text for the section. '.repeat( 60 ) }</p><!-- /wp:paragraph -->`;
	}
	return requestUtils.createPost( { title: `Perftoc spec ${ Date.now() }`, status: 'publish', content } );
}

/** Set the sticky-header offset and smooth scrolling on Settings → Table of Contents. */
export async function saveScrollSettings( page: Page, offset: number, smooth: boolean ): Promise< void > {
	await page.goto( SCREEN );
	await page.locator( '#perftoc-offset' ).fill( String( offset ) );
	await page.getByLabel( 'Smooth scrolling' ).setChecked( smooth );
	await page.getByRole( 'button', { name: 'Save Changes' } ).click();
	await expect( page.locator( '.notice-success' ) ).toBeVisible();
}
