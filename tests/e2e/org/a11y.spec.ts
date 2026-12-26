import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from '../utils/debug-log';
import { OUR_SCREEN, setPluginStatus } from '../utils/main-flow';

// Org pain suite, accessibility (QUALITY §3, SPEC §8 F7, #48): axe-core on our one screen, Settings →
// Table of Contents, failing on any violation of impact serious or critical. Moderate and minor ones
// are attached to the test's report, not failed on. Ported from Activity Log's tests/e2e/org/a11y.spec.ts.
//
// axe-core is injected from node_modules (the dev image's copy, which CI's dev-check uses too; it is
// in package-lock.json through @wordpress/scripts), not through @axe-core/playwright: calling
// axe.run() ourselves is all the wrapper would do here.
//
// Only our part of the page is checked: #wpbody-content, without WordPress core's chrome around it
// (admin bar, admin menu, footer), which isn't ours to fix.
const AXE = require.resolve( 'axe-core/axe.min.js' );
const TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const FAIL_ON = [ 'serious', 'critical' ];
const WRAPPER = [ '#wpbody-content' ];
const OPTION = 'perftoc_settings';
const SCREEN = OUR_SCREEN ?? '';

type Violation = { id: string; impact: string | null; help: string; nodes: string[] };

async function axeViolations( page: Page, include: string[] ): Promise< Violation[] > {
	await page.addScriptTag( { path: AXE } );
	return page.evaluate( async ( { tags, selectors } ) => {
		// @ts-expect-error axe is the global the injected script defines.
		const results = await window.axe.run( { include: selectors.map( ( s: string ) => [ s ] ) }, { runOnly: { type: 'tag', values: tags } } );
		return results.violations.map( ( v: { id: string; impact: string | null; help: string; nodes: { target: string[] }[] } ) => ( {
			id: v.id,
			impact: v.impact,
			help: v.help,
			nodes: v.nodes.map( ( node ) => node.target.join( ' ' ) ),
		} ) );
	}, { tags: TAGS, selectors: include } );
}

async function expectAccessible( page: Page, name: string ): Promise< void > {
	const violations = await axeViolations( page, WRAPPER );
	await test.info().attach( `axe-${ name }`, { body: JSON.stringify( violations, null, '\t' ), contentType: 'application/json' } );
	const blocking = violations.filter( ( v ) => FAIL_ON.includes( v.impact ?? '' ) );
	expect( blocking, `serious or critical axe violations on ${ name }` ).toEqual( [] );
}

test.describe( 'Org pain suite: accessibility', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		wpCli( `option delete ${ OPTION }` );
	} );

	test.afterEach( () => {
		// No stored value means the defaults, as before the spec.
		wpCli( `option delete ${ OPTION }` );
	} );

	test( 'the settings screen, default settings', async ( { page } ) => {
		await page.goto( SCREEN );
		await expect( page.getByRole( 'button', { name: 'Save Changes' } ) ).toBeVisible();
		await expectAccessible( page, 'settings' );
	} );

	test( 'the settings screen, after a save that corrects a value', async ( { page } ) => {
		await page.goto( SCREEN );
		// The browser's own min="1" would stop the 0 before it is sent: the server's correction is what we check.
		await page.locator( '#wpbody-content form' ).evaluate( ( form ) => ( ( form as HTMLFormElement ).noValidate = true ) );
		await page.getByLabel( 'Minimum headings' ).fill( '0' );
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.locator( '.notice-warning', { hasText: 'Some values were corrected: Minimum headings.' } ) ).toBeVisible();
		await expectAccessible( page, 'settings-corrected' );
	} );
} );
