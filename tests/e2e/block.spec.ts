import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Table of Contents block', () => {
	// Posts left behind change the front-end query budget, so the spec removes what it made.
	test.afterEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllPosts();
	} );

	test( 'previews the headings live, follows the settings and prints on the front end', async ( { admin, editor, page } ) => {
		await admin.createNewPost( { title: 'TOC block' } );
		const heading = async ( level: number, text: string ) =>
			editor.insertBlock( { name: 'core/heading', attributes: { level, content: text } } );
		await heading( 2, 'Intro' );
		await heading( 2, 'Setup' );
		await heading( 3, 'Install' );
		await heading( 2, 'Use' );
		await editor.insertBlock( { name: 'performant-table-of-contents/toc' } );

		const preview = editor.canvas.locator( '[data-type="performant-table-of-contents/toc"]' );
		await expect( preview.locator( 'li' ) ).toHaveCount( 4 );
		await expect( preview.locator( 'li', { hasText: 'Setup' } ).locator( 'ul li', { hasText: 'Install' } ) ).toHaveCount( 1 );

		await heading( 2, 'More' );
		await expect( preview.locator( 'li', { hasText: 'More' } ) ).toHaveCount( 1 );

		await preview.click();
		await editor.openDocumentSettingsSidebar();
		await page.getByRole( 'checkbox', { name: 'H3', exact: true } ).uncheck();
		await expect( preview.locator( 'li', { hasText: 'Install' } ) ).toHaveCount( 0 );

		const postId = await editor.publishPost();
		await page.goto( `/?p=${ postId }` );
		for ( const id of [ 'intro', 'setup', 'use', 'more' ] ) {
			await expect( page.locator( `.perftoc a[href="#${ id }"], a[href="#${ id }"]` ).first() ).toBeVisible();
		}
	} );

	test( 'sub-headings and keep-in-view controls preview and publish', async ( { admin, editor, page } ) => {
		await admin.createNewPost( { title: 'TOC sub' } );
		await editor.insertBlock( { name: 'core/heading', attributes: { level: 2, content: 'Setup' } } );
		await editor.insertBlock( { name: 'core/heading', attributes: { level: 3, content: 'Install' } } );
		await editor.insertBlock( { name: 'performant-table-of-contents/toc' } );

		const preview = editor.canvas.locator( '[data-type="performant-table-of-contents/toc"]' );
		await preview.click();
		await editor.openDocumentSettingsSidebar();
		await page.getByRole( 'combobox', { name: 'Sub-headings' } ).selectOption( 'closed' );
		const details = preview.locator( 'details' );
		await expect( details ).toHaveCount( 1 );
		await expect( details ).not.toHaveAttribute( 'open', /.*/ );
		await expect( details.locator( 'summary' ) ).toHaveText( 'Sections under Setup' );
		await expect( details.getByText( 'Install' ) ).toHaveCount( 1 );

		await page.getByRole( 'checkbox', { name: 'Keep the list in view while reading' } ).check();
		await expect( page.getByText( 'Stays in view only while its parent container is on screen; some themes stop this.' ) ).toBeVisible();

		const postId = await editor.publishPost();
		await page.goto( `/?p=${ postId }` );
		await expect( page.locator( 'details.perftoc-sub:not([open])' ) ).toHaveCount( 1 );
		await expect( page.locator( 'nav.perftoc-sticky' ) ).toHaveCount( 1 );
	} );

	test( 'a post with only the block asks for a heading', async ( { admin, editor } ) => {
		await admin.createNewPost( { title: 'Empty TOC' } );
		await editor.insertBlock( { name: 'performant-table-of-contents/toc' } );
		await expect( editor.canvas.getByText( 'Add a heading to see the list' ) ).toBeVisible();
	} );
} );
