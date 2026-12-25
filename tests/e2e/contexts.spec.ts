import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { setPluginStatus } from './utils/main-flow';

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';
const WORD = 'perftocneedle';
const heading = ( text: string ) => `<!-- wp:heading --><h2 class="wp-block-heading">${ text }</h2><!-- /wp:heading -->`;

async function saveSettings( page: Page ): Promise< void > {
	await page.goto( SCREEN );
	await page.getByLabel( 'Posts', { exact: true } ).check();
	await page.getByLabel( 'Minimum headings' ).fill( '1' );
	await page.getByRole( 'button', { name: 'Save Changes' } ).click();
	await expect( page.locator( '.notice-success' ) ).toBeVisible();
}

test.describe( 'Where the automatic list prints (SPEC §6 rule 1)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.deleteAllPosts();
		const categories = ( await requestUtils.rest( { path: '/wp/v2/categories', params: { per_page: 100, search: 'Perftoc' } } ) ) as { id: number }[];
		for ( const { id } of categories ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/categories/${ id }`, params: { force: true } } );
		}
	} );

	test( 'only on a single post, and every other document is identical with the plugin off', async ( {
		page,
		requestUtils,
		playwright,
		baseURL,
	} ) => {
		await saveSettings( page );
		// The dev site's rewrite rules are stale (no category rule until they are flushed); saving permalinks flushes them.
		await page.goto( '/wp-admin/options-permalink.php' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '#setting-error-settings_updated' ) ).toBeVisible();
		const category = ( await requestUtils.rest( { method: 'POST', path: '/wp/v2/categories', data: { name: `Perftoc ${ Date.now() }` } } ) ) as { id: number; link: string };
		const posts = [];
		for ( let i = 1; i <= 3; i++ ) {
			posts.push(
				await requestUtils.createPost( {
					title: `${ WORD } post ${ i }`,
					status: 'publish',
					// Fixed dates pin the feed's lastBuildDate.
					date: `2020-01-0${ i }T10:00:00`,
					content: `<!-- wp:paragraph --><p>Body ${ i }</p><!-- /wp:paragraph -->` + heading( `One ${ i }` ) + heading( `Two ${ i }` ),
				} )
			);
		}

		await requestUtils.rest( { method: 'POST', path: `/wp/v2/posts/${ posts[ 0 ].id }`, data: { categories: [ category.id ] } } );

		// Visitors, not the administrator: what the public gets.
		const visitor = await playwright.request.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		const paths = [
			'/',
			`/?cat=${ category.id }`,
			`/?s=${ WORD }`,
			'/feed/',
			`/wp-json/wp/v2/posts/${ posts[ 0 ].id }`,
			`/wp-json/wp/v2/posts?search=${ WORD }&orderby=id&order=asc`,
		];
		const fetchAll = async () => {
			const out: Record< string, string > = {};
			for ( const path of paths ) {
				const response = await visitor.get( path );
				expect( response.status(), path ).toBe( 200 );
				out[ path ] = await response.text();
			}
			return out;
		};

		const active = await fetchAll();
		for ( const path of paths ) {
			expect( active[ path ], `${ path } has no list` ).not.toMatch( /class=\\?"perftoc|data-perftoc|perftoc-list/ );
		}
		const single = await visitor.get( posts[ 1 ].link );
		expect( await single.text(), 'a single post has the list' ).toContain( 'class="perftoc"' );

		await setPluginStatus( requestUtils, 'inactive' );
		const inactive = await fetchAll();
		for ( const path of paths ) {
			expect( active[ path ], `${ path } is the same with the plugin off` ).toBe( inactive[ path ] );
		}
		await visitor.dispose();
	} );
} );
