import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { perfHarness, perfSamples } from './utils/debug-log';

// A ~100 KB page (SPEC §10): 100 links print and the added queries are asserted; the server time is only
// recorded (large-page-times.txt), never asserted (factory DECISIONS row 109). Runs in the full suite.
const PLUGIN = 'performant-table-of-contents/performant-table-of-contents';
const HEADINGS = 2000;
const LOADS = 10;

function median( values: number[] ): number {
	const sorted = [ ...values ].sort( ( a, b ) => a - b );
	const middle = Math.floor( sorted.length / 2 );
	return sorted.length % 2 ? sorted[ middle ] : ( sorted[ middle - 1 ] + sorted[ middle ] ) / 2;
}

test.describe( 'Large page', () => {
	test.describe.configure( { timeout: 300_000 } );

	let postId = 0;

	test.beforeAll( () => perfHarness( 'on' ) );

	test.afterAll( async ( { requestUtils } ) => {
		perfHarness( 'off' );
		await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status: 'active' } } );
		if ( postId ) {
			await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } );
		}
	} );

	test( '2,000 headings list 100 links and add at most one query; time recorded', async ( { requestUtils, page, baseURL }, testInfo ) => {
		let content = '<!-- wp:performant-table-of-contents/toc /-->';
		for ( let i = 1; i <= HEADINGS; i++ ) {
			content += `<!-- wp:heading --><h2 class="wp-block-heading">Heading ${ i }</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Paragraph ${ i } of the large page.</p><!-- /wp:paragraph -->`;
		}
		const post = await requestUtils.createPost( { title: 'Large page', content, status: 'publish' } );
		postId = post.id;
		const path = new URL( post.link ).pathname + new URL( post.link ).search;

		const times: Record< string, number[] > = { inactive: [], active: [] };
		const queries: Record< string, number[] > = { inactive: [], active: [] };
		for ( const [ state, status ] of [ [ 'inactive', 'inactive' ], [ 'active', 'active' ] ] ) {
			await requestUtils.rest( { method: 'PUT', path: `/wp/v2/plugins/${ PLUGIN }`, data: { status } } );
			await fetch( new URL( path, baseURL ) ); // warm-up
			perfSamples();
			for ( let i = 0; i < LOADS; i++ ) {
				await fetch( new URL( path, baseURL ), { headers: { 'X-Perftoc-Perf': '1' } } );
			}
			const rows = perfSamples()[ path ] ?? [];
			expect( rows.length, `samples while ${ state }` ).toBeGreaterThan( 0 );
			times[ state ] = rows.map( ( row ) => row.total_ms );
			queries[ state ] = rows.map( ( row ) => row.queries );
		}

		const report = [
			`${ HEADINGS } headings, ${ LOADS } loads each, median server time (not gated):`,
			`  inactive ${ median( times.inactive ).toFixed( 2 ) } ms, active ${ median( times.active ).toFixed( 2 ) } ms, added ${ ( median( times.active ) - median( times.inactive ) ).toFixed( 2 ) } ms`,
			`  queries inactive ${ median( queries.inactive ) }, active ${ median( queries.active ) }`,
		].join( '\n' );
		await testInfo.attach( 'large-page-times.txt', { body: report, contentType: 'text/plain' } );

		// SPEC §10 budgets +1 here: the settings option is autoload-off, so the one page that prints a list
		// reads it with one query. Exact, so a second query (a regression) fails; the numbers are in the report.
		expect( median( queries.active ) - median( queries.inactive ), `exactly +1 query (the settings option)\n${ report }` ).toBe( 1 );
		await page.goto( path );
		await expect( page.locator( '.perftoc a' ) ).toHaveCount( 100 );
	} );
} );
