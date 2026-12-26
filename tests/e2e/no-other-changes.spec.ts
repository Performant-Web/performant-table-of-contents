import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { setPluginStatus } from './utils/main-flow';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';
const IMG = 'http://localhost/wp-content/uploads/none.png';

const CONTENT =
	`<!-- wp:image --><figure class="wp-block-image"><a href="https://example.com/pic"><img src="${ IMG }" alt="A picture"/></a></figure><!-- /wp:image -->` +
	'<!-- wp:paragraph --><p>Text with a <a href="https://example.com/x">link</a>.</p><!-- /wp:paragraph -->' +
	'<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://example.com/b">Press</a></div><!-- /wp:button --></div><!-- /wp:buttons -->' +
	'<!-- wp:heading --><h2 class="wp-block-heading" id="author-set">Author set</h2><!-- /wp:heading -->' +
	'<!-- wp:heading --><h2 class="wp-block-heading">First plain</h2><!-- /wp:heading -->' +
	'<!-- wp:heading --><h3 class="wp-block-heading">Second plain</h3><!-- /wp:heading -->' +
	'<!-- wp:performant-table-of-contents/toc /-->';

/** The content area of a page, with our list and the ids we added taken out, and the pieces to compare. */
async function inspect( page: Page, html: string ) {
	return page.evaluate( ( source ) => {
		const doc = new DOMParser().parseFromString( source, 'text/html' );
		const area = doc.querySelector( '.entry-content, .wp-block-post-content' )!;
		const outside = [ ...doc.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ) ].filter( ( h ) => ! area.contains( h ) );
		const outsideIds = outside.map( ( h ) => h.getAttribute( 'id' ) );
		area.querySelectorAll( '.perftoc, style[data-perftoc-style]' ).forEach( ( n ) => n.remove() );
		area.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ).forEach( ( h ) => {
			if ( h.id !== 'author-set' ) {
				h.removeAttribute( 'id' );
			}
		} );
		return {
			content: area.innerHTML,
			image: area.querySelector( 'a:has(> img)' )?.outerHTML ?? '',
			outsideIds,
		};
	}, html );
}

test.describe( 'The page changes only by heading ids and the list (SPEC §6 rule 2)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.deleteAllPosts();
	} );

	test( 'content, images and links are untouched', async ( { page, requestUtils, playwright, baseURL } ) => {
		await page.goto( SCREEN );
		await page.getByLabel( 'Posts', { exact: true } ).check();
		await page.getByLabel( 'Minimum headings' ).fill( '1' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();

		// Made while the plugin is off, so nothing of ours has touched the stored content yet.
		await setPluginStatus( requestUtils, 'inactive' );
		const post = await requestUtils.createPost( { title: 'No other changes', status: 'publish', date: '2020-01-01T10:00:00', content: CONTENT } );
		const visitor = await playwright.request.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		await page.goto( 'about:blank' );
		const inactive = await inspect( page, await ( await visitor.get( post.link ) ).text() );
		expect( inactive.image ).toContain( '<img' );

		await setPluginStatus( requestUtils, 'active' );
		const activeHtml = await ( await visitor.get( post.link ) ).text();
		expect( activeHtml, 'the list is there' ).toContain( 'class="perftoc"' );
		expect( activeHtml ).toContain( 'id="author-set"' );
		const rendered = await inspect( page, activeHtml );

		// Saving the post again runs the id writer on the stored content.
		await requestUtils.rest( { method: 'POST', path: `/wp/v2/posts/${ post.id }`, data: { content: CONTENT } } );
		const saved = await inspect( page, await ( await visitor.get( post.link ) ).text() );
		await visitor.dispose();

		for ( const [ name, active ] of Object.entries( { rendered, saved } ) ) {
			expect( active.image, `${ name }: the image and its link` ).toBe( inactive.image );
			expect( active.content, `${ name }: the content` ).toBe( inactive.content );
			expect( active.outsideIds, `${ name }: no id on the site title or other headings` ).toEqual( inactive.outsideIds );
		}
	} );
} );
