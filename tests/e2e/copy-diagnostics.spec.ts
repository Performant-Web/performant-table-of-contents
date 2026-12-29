import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';

// SPEC F7 and F12: the Copy diagnostics block must say what the site itself says, and nothing personal.
// The block is read from the read-only textarea on Settings (what the Copy button copies). WP-CLI on the
// same site is the source of truth.

const SCREEN = '/wp-admin/options-general.php?page=performant-table-of-contents';
const OPTION = 'perftoc_settings';
const CANARY_TITLE = 'Diagnostics canary 7Q';
const CANARY_SLUG = 'diagnostics-canary-7q';

// Every key Settings::defaults() has, so the block must print one line for each.
const SETTINGS_KEYS = [
	'post_types', 'position', 'min_headings', 'levels', 'ordered', 'title', 'collapsed', 'offset', 'smooth',
	'sub_headings', 'sticky', 'text_color', 'link_color', 'background_color', 'border_color', 'max_width',
	'font_size', 'keep_data',
];

// Non-default values the spec saves: one number, one boolean, one choice and one colour (a v0.2 key).
const KNOWN_SETTINGS = { min_headings: 4, ordered: true, position: 'top', link_color: '#1a2b3c' };

/** Single-quote a value for the shell that wpCli() runs. */
const sq = ( value: string ): string => `'${ value.replace( /'/g, `'\\''` ) }'`;

/** `key: value` lines, as Diagnostics::text() writes them. */
function parseBlock( text: string ): Map< string, string > {
	const pairs = new Map< string, string >();
	for ( const line of text.split( '\n' ) ) {
		const at = line.indexOf( ': ' );
		if ( at > 0 ) {
			pairs.set( line.slice( 0, at ), line.slice( at + 2 ) );
		}
	}
	return pairs;
}

/** Mirrors Diagnostics::format(): how a settings value is printed. */
function formatSetting( key: string, value: unknown ): string {
	if ( key === 'title' ) {
		return value === null || value === '' ? 'empty' : 'set';
	}
	if ( typeof value === 'boolean' ) {
		return value ? 'yes' : 'no';
	}
	if ( Array.isArray( value ) ) {
		return value.map( String ).join( ', ' );
	}
	return value === null || value === undefined ? '' : String( value );
}

/** The site's active plugins as `Title version`, from WP-CLI. */
function activePluginsFromCli(): string[] {
	const slugs: { name: string }[] = JSON.parse( wpCli( 'plugin list --status=active --format=json' ) || '[]' );
	return slugs.map( ( { name } ) => {
		const { title, version } = JSON.parse( wpCli( `plugin get ${ name } --fields=title,version --format=json` ) );
		return `${ title } ${ version }`;
	} );
}

/** Split a comma list into sorted items, so the order (option order vs. alphabetical) does not matter. */
const items = ( list: string ): string[] => ( list === '' ? [] : list.split( ', ' ) ).sort();

test.describe( 'Copy diagnostics block', () => {
	let originalSettings = '';
	let canaryId = '';
	let canaryUrl = '';
	// The site's real user 1: the block must never print this login or email.
	let adminLogin = '';
	let adminEmail = '';

	test.beforeAll( () => {
		// Keep what the site had, so afterAll can put it back exactly.
		originalSettings = wpCli( `option get ${ OPTION } --format=json` ).trim();
		adminLogin = wpCli( 'user get 1 --field=user_login' ).trim();
		adminEmail = wpCli( 'user get 1 --field=user_email' ).trim();
		// A leftover canary from an interrupted run would make the slug unique-ified; remove it first.
		wpCli( `post delete $(wp post list --post_type=any --name=${ CANARY_SLUG } --format=ids) --force` );
		canaryId = wpCli( `post create --post_title=${ sq( CANARY_TITLE ) } --post_name=${ CANARY_SLUG } --post_status=publish --porcelain` ).trim();
		canaryUrl = wpCli( `eval ${ sq( `echo get_permalink( ${ canaryId } );` ) }` ).trim();
	} );

	test.afterAll( () => {
		if ( canaryId ) {
			wpCli( `post delete ${ canaryId } --force` );
		}
		if ( originalSettings === '' ) {
			wpCli( `option delete ${ OPTION }` );
		} else {
			wpCli( `option update ${ OPTION } ${ sq( originalSettings ) } --format=json` );
		}
	} );

	test( 'every value matches WP-CLI, and the canary post and admin user are left out', async ( { page } ) => {
		wpCli( `option update ${ OPTION } ${ sq( JSON.stringify( KNOWN_SETTINGS ) ) } --format=json` );

		await page.goto( SCREEN );
		const block = parseBlock( await page.locator( '#perftoc-diagnostics' ).inputValue() );

		// A failed WP-CLI call returns '' (wpCli() appends || true), so each value the block is compared with
		// must be non-empty first; otherwise an empty string could match an empty line.
		const pluginVersion = JSON.parse( wpCli( 'plugin get performant-table-of-contents --fields=version --format=json' ) || '{}' ).version;
		const coreVersion = wpCli( 'core version' ).trim();
		const themeSlug = wpCli( 'theme list --status=active --field=name' ).trim().split( '\n' )[ 0 ];
		const theme = JSON.parse( wpCli( `theme get ${ themeSlug } --fields=name,version --format=json` ) || '{}' );
		const dbVersion = wpCli( 'option get perftoc_db_version' ).trim();
		expect( pluginVersion, 'WP-CLI plugin version' ).toBeTruthy();
		expect( coreVersion, 'WP-CLI core version' ).toBeTruthy();
		expect( theme.name, 'WP-CLI theme name' ).toBeTruthy();
		expect( theme.version, 'WP-CLI theme version' ).toBeTruthy();
		expect( dbVersion, 'WP-CLI perftoc_db_version' ).toBeTruthy();
		expect( adminLogin, 'WP-CLI user 1 login' ).toBeTruthy();
		expect( adminEmail, 'WP-CLI user 1 email' ).toBeTruthy();

		// Versions and the theme.
		expect( block.get( 'Plugin version' ) ).toBe( pluginVersion );
		expect( block.get( 'WordPress version' ) ).toBe( coreVersion );
		expect( block.get( 'Theme' ) ).toBe( `${ theme.name } ${ theme.version }` );

		// Active plugins: the same names and versions, whatever order each side lists them in.
		expect( items( block.get( 'Active plugins' ) ?? '' ) ).toEqual( activePluginsFromCli().sort() );

		// The database version the plugin stored.
		expect( block.get( 'perftoc_db_version' ) ).toBe( dbVersion );

		// Every settings key has a line, and each stored value prints as Diagnostics::format() would.
		const stored: Record< string, unknown > = JSON.parse( wpCli( `option get ${ OPTION } --format=json` ) || '{}' );
		for ( const key of Object.keys( KNOWN_SETTINGS ) ) {
			expect( stored, `stored ${ key }` ).toHaveProperty( key );
		}
		for ( const [ key ] of Object.entries( KNOWN_SETTINGS ) ) {
			expect( block.get( `perftoc_settings.${ key }` ), key ).toBe( formatSetting( key, stored[ key ] ) );
		}
		for ( const key of SETTINGS_KEYS ) {
			expect( block.has( `perftoc_settings.${ key }` ), `a line for ${ key }` ).toBe( true );
		}

		// Nothing personal: no canary title, slug or URL, and no login or email of the site's user 1.
		const text = await page.locator( '#perftoc-diagnostics' ).inputValue();
		expect( text ).not.toContain( CANARY_TITLE );
		expect( text ).not.toContain( CANARY_SLUG );
		expect( text ).not.toContain( canaryUrl );
		expect( text ).not.toContain( adminEmail );
		expect( text ).not.toContain( adminLogin );
		expect( text ).not.toMatch( /\badmin\b/i );
	} );
} );
