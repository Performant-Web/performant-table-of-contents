import { test, expect, type Page } from '@wordpress/e2e-test-utils-playwright';
import { testsCli, wpCli } from './utils/debug-log';
import { OUR_SCREEN, setPluginStatus } from './utils/main-flow';

// Visual regression (#48, QUALITY §3, tests/e2e/org/README.md): our one screen, Settings → Table of
// Contents, with default settings, left-to-right and right-to-left. Ported from Activity Log's
// tests/e2e/admin-visual.spec.ts. It lives in tests/e2e/, not tests/e2e/org/, because the
// visual-baselines workflow commits only tests/e2e/<spec>-snapshots/*.png.
//
// Baselines are made in the dev image (chrome-linux) by the visual-baselines workflow (the label
// `update-baselines` on the PR), never by hand. The shot is our screen's .wrap only, so the admin
// menu and the footer with the WordPress version are outside it.
//
// Right-to-left without a language pack: tests/e2e/fixtures/rtl.php, copied into mu-plugins, turns
// the locale rtl while the option perftoc_e2e_rtl is 1.
const SCREEN = OUR_SCREEN ?? '';
const OPTION = 'perftoc_settings';
const MU_PLUGIN = 'wp-content/mu-plugins/perftoc-e2e-rtl.php';
const SHOT = { maxDiffPixelRatio: 0.01, threshold: 0.05, animations: 'disabled' } as const;

function rtl( on: boolean ): void {
	wpCli( on ? 'option update perftoc_e2e_rtl 1 --autoload=no' : 'option delete perftoc_e2e_rtl' );
}

/** Only our screen's own content: other plugins' notices are not ours to shoot. */
async function steady( page: Page ): Promise< void > {
	await page.addStyleTag( { content: '#wpbody-content .wrap .notice { display: none !important; }' } );
	// The admin bar's empty middle: a corner would open its account menu in one direction or the other.
	await page.mouse.move( ( page.viewportSize()?.width ?? 1280 ) / 2, 4 );
	await page.evaluate( () => ( document.activeElement as HTMLElement | null )?.blur() );
	await page.evaluate( () => document.fonts.ready );
}

async function shoot( page: Page, name: string ): Promise< void > {
	await expect( page.getByLabel( 'Minimum headings' ) ).toHaveValue( '3' );
	await steady( page );
	await expect( page.locator( '#wpbody-content .wrap' ) ).toHaveScreenshot( name, SHOT );
}

test.describe( 'Settings screen, visual', () => {
	test.beforeAll( () => {
		testsCli( `mkdir -p wp-content/mu-plugins && cp wp-content/plugins/performant-table-of-contents/tests/e2e/fixtures/rtl.php ${ MU_PLUGIN }` );
	} );

	test.beforeEach( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		wpCli( `option delete ${ OPTION }` );
	} );

	test.afterEach( () => {
		rtl( false );
	} );

	test.afterAll( () => {
		rtl( false );
		testsCli( `rm -f ${ MU_PLUGIN }` );

		// Nothing of the spec stays behind.
		expect( wpCli( 'option get perftoc_e2e_rtl' ).trim() ).toBe( '' );
		expect( testsCli( `test -e ${ MU_PLUGIN } && echo yes || echo no` ).trim() ).toBe( 'no' );
	} );

	test( 'left-to-right', async ( { page } ) => {
		await page.goto( SCREEN );
		await expect( page.locator( 'html' ) ).not.toHaveAttribute( 'dir', 'rtl' );
		await shoot( page, 'settings-ltr.png' );
	} );

	test( 'right-to-left', async ( { page } ) => {
		rtl( true );
		await page.goto( SCREEN );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'dir', 'rtl' );
		await shoot( page, 'settings-rtl.png' );
	} );
} );
