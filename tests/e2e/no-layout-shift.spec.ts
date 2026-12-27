import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { setPluginStatus } from './utils/main-flow';
import { createNestedTocPost, createTocPost } from './utils/toc-post';

async function layoutShiftSum( page: Page, url: string ): Promise< number > {
	await page.goto( url, { waitUntil: 'load' } );
	return page.evaluate(
		() =>
			new Promise< number >( ( resolve ) => {
				requestAnimationFrame( () => {
					const observer = new PerformanceObserver( () => {} );
					observer.observe( { type: 'layout-shift', buffered: true } );
					const sum = observer
						.takeRecords()
						.reduce( ( total, entry ) => total + ( ( entry as unknown as { value: number } ).value ?? 0 ), 0 );
					observer.disconnect();
					resolve( sum );
				} );
			} )
	);
}

test.describe( 'No layout shift (SPEC §6 rule 3, §10)', () => {
	test.afterEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.deleteAllPosts();
	} );

	test( 'the list adds no shift and no script', async ( { page, requestUtils } ) => {
		const post = await createTocPost( requestUtils, {}, 10 );

		const active = await layoutShiftSum( page, post.link );
		await expect( page.locator( 'nav.perftoc' ) ).toBeVisible();
		const scripts = await page.locator( 'script' ).evaluateAll( ( nodes ) =>
			nodes.map( ( n ) => `${ n.id } ${ ( n as HTMLScriptElement ).src }` ).filter( ( s ) => /perftoc|performant-table-of-contents/.test( s ) )
		);
		expect( scripts, 'no script of ours on the page' ).toEqual( [] );

		await setPluginStatus( requestUtils, 'inactive' );
		const inactive = await layoutShiftSum( page, post.link );
		await expect( page.locator( 'nav.perftoc' ) ).toHaveCount( 0 );

		// Browsers report sub-microscopic float noise (about 1e-7) for any in-flow content; 0.0001 is far below a visible shift.
		expect( active ).toBeLessThanOrEqual( inactive + 0.0001 );
	} );

	for ( const subHeadings of [ 'closed', 'open' ] ) {
		test( `sticky with sub-headings ${ subHeadings } adds no shift and no script`, async ( { page, requestUtils } ) => {
			const post = await createNestedTocPost( requestUtils, { sticky: true, subHeadings } );

			const active = await layoutShiftSum( page, post.link );
			await expect( page.locator( 'nav.perftoc' ) ).toBeVisible();
			const scripts = await page.locator( 'script' ).evaluateAll( ( nodes ) =>
				nodes.map( ( n ) => `${ n.id } ${ ( n as HTMLScriptElement ).src }` ).filter( ( s ) => /perftoc|performant-table-of-contents/.test( s ) )
			);
			expect( scripts, 'no script of ours on the page' ).toEqual( [] );

			await setPluginStatus( requestUtils, 'inactive' );
			const inactive = await layoutShiftSum( page, post.link );
			await expect( page.locator( 'nav.perftoc' ) ).toHaveCount( 0 );
			expect( active ).toBeLessThanOrEqual( inactive + 0.0001 );
		} );
	}
} );
