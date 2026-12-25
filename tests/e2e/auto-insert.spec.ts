import { test, expect } from '@wordpress/e2e-test-utils-playwright';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';

test.describe( 'Automatic list', () => {
	// Posts left behind change the front-end query budget, so the spec removes what it made.
	test.afterEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'appears on chosen posts and stops with the opt-out', async ( { page, requestUtils, admin, editor } ) => {
		await page.goto( SCREEN );
		await page.getByLabel( 'Posts', { exact: true } ).check();
		await page.getByLabel( 'Minimum headings' ).fill( '3' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();

		const post = await requestUtils.createPost( {
			title: 'Auto insert flow',
			status: 'publish',
			content:
				'<!-- wp:paragraph --><p>Intro</p><!-- /wp:paragraph -->' +
				'<!-- wp:heading --><h2 class="wp-block-heading">One</h2><!-- /wp:heading -->' +
				'<!-- wp:heading --><h2 class="wp-block-heading">Two</h2><!-- /wp:heading -->' +
				'<!-- wp:heading --><h2 class="wp-block-heading">Three</h2><!-- /wp:heading -->',
		} );

		await page.goto( post.link );
		const list = page.locator( '.perftoc' );
		await expect( list ).toHaveCount( 1 );
		const before = await page.locator( 'h2' ).first().evaluate( ( h ) => h.previousElementSibling?.matches( '.perftoc, nav' ) ?? false );
		expect( before ).toBe( true );

		await page.goto( '/' );
		await expect( page.locator( '.perftoc' ) ).toHaveCount( 0 );

		await admin.editPost( post.id );
		await editor.openDocumentSettingsSidebar();
		const box = page.getByRole( 'checkbox', { name: 'No table of contents on this post' } );
		if ( ! ( await box.isVisible() ) ) {
			// The side meta box is a collapsible panel in the sidebar.
			await page.getByRole( 'button', { name: 'Table of Contents', exact: true } ).click();
		}
		await box.check();
		// Meta boxes are saved by a separate request once the post itself is saved.
		const metaSaved = page.waitForResponse( ( r ) => r.url().includes( 'meta-box-loader=1' ) && r.request().method() === 'POST' );
		await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
		await metaSaved;

		await page.goto( post.link );
		await expect( page.locator( '.perftoc' ) ).toHaveCount( 0 );
	} );
} );
