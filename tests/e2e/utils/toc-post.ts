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

/** A published post with the block, H2 "Intro", H2 "Setup" with H3 "Install" and "Configure", and H2 "Use". */
export async function createNestedTocPost( requestUtils: RequestUtils, attributes: Record< string, unknown > ) {
	const filler = `<!-- wp:paragraph --><p>${ 'Filler text for the section. '.repeat( 60 ) }</p><!-- /wp:paragraph -->`;
	const heading = ( level: number, text: string ) =>
		`<!-- wp:heading ${ JSON.stringify( { level } ) } --><h${ level } class="wp-block-heading">${ text }</h${ level }><!-- /wp:heading -->`;
	let content = `<!-- wp:performant-table-of-contents/toc ${ JSON.stringify( attributes ) } /-->`;
	for ( const [ level, text ] of [ [ 2, 'Intro' ], [ 2, 'Setup' ], [ 3, 'Install' ], [ 3, 'Configure' ], [ 2, 'Use' ] ] as const ) {
		content += heading( level, text ) + filler;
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
