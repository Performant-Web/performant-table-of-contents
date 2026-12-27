<?php
/**
 * The settings screen: Settings → Table of Contents.
 *
 * @package Performant\TableOfContents
 */

namespace Performant\TableOfContents;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- save() runs check_admin_referer() before it reads $_POST.

/**
 * Reads and saves Settings with native WordPress markup: no style, and one small script for Copy diagnostics (SPEC §9 component 3).
 * Posts back to itself instead of options.php, because Settings::update() returns the corrected keys we name.
 */
final class SettingsScreen {

	public const SLUG   = 'performant-table-of-contents';
	public const NONCE  = 'perftoc_settings';
	private const FIELD = 'perftoc';

	/**
	 * The screen's hook suffix, set by add_menu().
	 *
	 * @var string|false
	 */
	private static $hook = false;

	/**
	 * Hook the menu entry and the copy script (admin only).
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Load the copy script on our screen only.
	 *
	 * @param string $hook_suffix The admin page being loaded.
	 */
	public static function enqueue( $hook_suffix ): void {
		if ( false === self::$hook || self::$hook !== $hook_suffix ) {
			return;
		}
		wp_enqueue_script( 'perftoc-copy-diagnostics', plugins_url( 'assets/admin/copy-diagnostics.js', PERFTOC_FILE ), array(), PERFTOC_VERSION, true );
	}

	/**
	 * Add the one submenu under Settings.
	 */
	public static function add_menu(): void {
		self::$hook = add_options_page(
			__( 'Table of Contents', 'performant-table-of-contents' ),
			__( 'Table of Contents', 'performant-table-of-contents' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Field labels by settings key, used by the form and by the "corrected" notice.
	 *
	 * @return array<string,string>
	 */
	public static function labels(): array {
		return array(
			'post_types'       => __( 'Add automatically to', 'performant-table-of-contents' ),
			'position'         => __( 'Position', 'performant-table-of-contents' ),
			'min_headings'     => __( 'Minimum headings', 'performant-table-of-contents' ),
			'levels'           => __( 'Heading levels', 'performant-table-of-contents' ),
			'ordered'          => __( 'List type', 'performant-table-of-contents' ),
			'title'            => __( 'Title', 'performant-table-of-contents' ),
			'collapsed'        => __( 'Start collapsed', 'performant-table-of-contents' ),
			'offset'           => __( 'Offset for a sticky header', 'performant-table-of-contents' ),
			'smooth'           => __( 'Smooth scrolling', 'performant-table-of-contents' ),
			'sub_headings'     => __( 'Sub-headings', 'performant-table-of-contents' ),
			'sticky'           => __( 'Keep the list in view while reading', 'performant-table-of-contents' ),
			'text_color'       => __( 'Text colour', 'performant-table-of-contents' ),
			'link_color'       => __( 'Link colour', 'performant-table-of-contents' ),
			'background_color' => __( 'Background colour', 'performant-table-of-contents' ),
			'border_color'     => __( 'Border colour', 'performant-table-of-contents' ),
			'max_width'        => __( 'Maximum width', 'performant-table-of-contents' ),
			'font_size'        => __( 'Font size', 'performant-table-of-contents' ),
			'keep_data'        => __( 'Keep data when the plugin is deleted', 'performant-table-of-contents' ),
		);
	}

	/**
	 * Print the screen, saving first when the form was posted.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'performant-table-of-contents' ), '', array( 'response' => 403 ) );
		}
		$notice = '';
		if ( isset( $_POST[ self::FIELD ] ) ) {
			$notice = self::save();
		}
		$settings = Settings::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Table of Contents', 'performant-table-of-contents' ); ?></h1>
			<?php echo wp_kses_post( $notice ); ?>
			<form method="post" action="">
				<?php wp_nonce_field( self::NONCE ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::FIELD ); ?>[submitted]" value="1">
				<table class="form-table" role="presentation">
					<?php self::rows( $settings ); ?>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php self::diagnostics(); ?>
		</div>
		<?php
	}

	/**
	 * The Diagnostics section: a read-only box, and a button that needs script.
	 */
	private static function diagnostics(): void {
		?>
		<h2><?php esc_html_e( 'Diagnostics', 'performant-table-of-contents' ); ?></h2>
		<p><label for="perftoc-diagnostics"><?php esc_html_e( 'Paste this into a support request. It has no post content, URLs or user details.', 'performant-table-of-contents' ); ?></label></p>
		<textarea id="perftoc-diagnostics" class="large-text code" rows="12" readonly><?php echo esc_textarea( Diagnostics::text() ); ?></textarea>
		<p class="hide-if-no-js">
			<button type="button" class="button" id="perftoc-copy-diagnostics"><?php esc_html_e( 'Copy diagnostics', 'performant-table-of-contents' ); ?></button>
			<span id="perftoc-copy-status" role="status" aria-live="polite" data-done="<?php echo esc_attr__( 'Copied.', 'performant-table-of-contents' ); ?>"></span>
		</p>
		<?php
	}

	/**
	 * Check, save and return the notice markup.
	 */
	private static function save(): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'performant-table-of-contents' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$corrected = Settings::update( self::collect() );
		return self::saved_notice( $corrected ) . self::contrast_notice();
	}

	/**
	 * The "saved" or "corrected" notice.
	 *
	 * @param string[] $corrected Keys Settings changed.
	 */
	private static function saved_notice( array $corrected ): string {
		if ( ! $corrected ) {
			return '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'performant-table-of-contents' ) . '</p></div>';
		}
		$labels = self::labels();
		$names  = implode( ', ', array_map( fn( string $key ): string => $labels[ $key ] ?? $key, $corrected ) );
		/* translators: %s: comma separated field names. */
		$text = sprintf( __( 'Some values were corrected: %s.', 'performant-table-of-contents' ), $names );
		return '<div class="notice notice-warning"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * A warning when the saved text and background colours are hard to read together.
	 */
	private static function contrast_notice(): string {
		$s = Settings::get();
		if ( '' === $s['text_color'] || '' === $s['background_color'] ) {
			return '';
		}
		$ratio = Appearance::contrast_ratio( $s['text_color'], $s['background_color'] );
		if ( $ratio >= 4.5 ) {
			return '';
		}
		/* translators: %s: the contrast ratio, such as 3.2. */
		$text = sprintf( __( 'The text and background colours have a contrast of %s:1, under 4.5:1, so the list may be hard to read.', 'performant-table-of-contents' ), number_format_i18n( $ratio, 1 ) );
		return '<div class="notice notice-warning"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * The posted values, with unticked checkboxes made explicit (Settings keeps defaults for absent keys).
	 *
	 * @return array<string,mixed>
	 */
	private static function collect(): array {
		$posted = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Settings::sanitize() cleans every key.
		$raw    = array(
			'post_types' => isset( $posted['post_types'] ) ? (array) $posted['post_types'] : array(),
			'levels'     => isset( $posted['levels'] ) ? (array) $posted['levels'] : array(),
			'title'      => $posted['title'] ?? '',
		);
		foreach ( array( 'ordered', 'collapsed', 'smooth', 'sticky', 'keep_data' ) as $key ) {
			$raw[ $key ] = isset( $posted[ $key ] ) && '' !== $posted[ $key ] && '0' !== $posted[ $key ];
		}
		foreach ( array( 'position', 'min_headings', 'offset', 'sub_headings', 'text_color', 'link_color', 'background_color', 'border_color', 'max_width', 'font_size' ) as $key ) {
			if ( isset( $posted[ $key ] ) ) {
				$raw[ $key ] = $posted[ $key ];
			}
		}
		return $raw;
	}

	/**
	 * Print every row of the form table.
	 *
	 * @param array<string,mixed> $s Current settings.
	 */
	private static function rows( array $s ): void {
		$labels = self::labels();
		$types  = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		$post_types = array();
		foreach ( $types as $slug => $type ) {
			$post_types[ $slug ] = $type->labels->name;
		}
		$levels = array();
		for ( $i = 2; $i <= 6; $i++ ) {
			$levels[ (string) $i ] = 'H' . $i;
		}

		self::row( $labels['post_types'], self::choices( 'checkbox', 'post_types', $labels['post_types'], $post_types, array_map( 'strval', $s['post_types'] ) ) );
		$positions = array(
			'before_first_heading' => __( 'Before the first heading', 'performant-table-of-contents' ),
			'top'                  => __( 'At the top of the content', 'performant-table-of-contents' ),
		);
		self::row( $labels['position'], self::choices( 'radio', 'position', $labels['position'], $positions, array( $s['position'] ) ) );
		self::row( $labels['min_headings'], self::input( 'number', 'min_headings', (string) $s['min_headings'], 'min="1" max="100" class="small-text"' ), 'min_headings' );
		self::row( $labels['levels'], self::choices( 'checkbox', 'levels', $labels['levels'], $levels, array_map( 'strval', $s['levels'] ) ) );
		$types_list = array(
			'0' => __( 'Bulleted', 'performant-table-of-contents' ),
			'1' => __( 'Numbered', 'performant-table-of-contents' ),
		);
		self::row( $labels['ordered'], self::choices( 'radio', 'ordered', $labels['ordered'], $types_list, array( $s['ordered'] ? '1' : '0' ) ) );
		$placeholder = esc_attr__( 'Contents', 'performant-table-of-contents' );
		self::row( $labels['title'], self::input( 'text', 'title', (string) ( $s['title'] ?? '' ), 'class="regular-text" placeholder="' . $placeholder . '"' ), 'title' );
		self::row( $labels['collapsed'], self::single( 'collapsed', (bool) $s['collapsed'] ), 'collapsed' );
		self::row(
			$labels['offset'],
			self::input( 'number', 'offset', (string) $s['offset'], 'min="0" max="500" class="small-text"' ) . ' px'
			. '<p class="description">' . esc_html__( "Set this to your sticky header's height if jump links land under it.", 'performant-table-of-contents' ) . '</p>',
			'offset'
		);
		self::row(
			$labels['smooth'],
			self::single( 'smooth', (bool) $s['smooth'] )
			. '<p class="description">' . esc_html__( 'Visitors who ask their browser for less motion still jump without animation.', 'performant-table-of-contents' ) . '</p>',
			'smooth'
		);
		self::design_rows( $s );
		self::row( $labels['keep_data'], self::single( 'keep_data', (bool) $s['keep_data'] ), 'keep_data' );
	}

	/**
	 * The v0.2 rows: sub-headings, keep in view and the six design options.
	 *
	 * @param array<string,mixed> $s Current settings.
	 */
	private static function design_rows( array $s ): void {
		$labels = self::labels();
		$modes  = array(
			'off'    => __( 'Off', 'performant-table-of-contents' ),
			'open'   => __( 'Open to start', 'performant-table-of-contents' ),
			'closed' => __( 'Closed to start', 'performant-table-of-contents' ),
		);
		self::row( $labels['sub_headings'], self::choices( 'radio', 'sub_headings', $labels['sub_headings'], $modes, array( (string) $s['sub_headings'] ) ) );
		self::row(
			$labels['sticky'],
			self::single( 'sticky', (bool) $s['sticky'] )
			. '<p class="description">' . esc_html__( 'Stays in view only while its parent container is on screen; some themes stop this.', 'performant-table-of-contents' ) . '</p>',
			'sticky'
		);
		$colour_note = esc_html__( "A hex colour such as #0a5ca8. Leave empty to use the theme's.", 'performant-table-of-contents' );
		foreach ( array( 'text_color', 'link_color', 'background_color', 'border_color' ) as $key ) {
			self::row(
				$labels[ $key ],
				self::input( 'text', $key, (string) $s[ $key ], 'class="small-text" maxlength="7"' ) . ( 'text_color' === $key ? '<p class="description">' . $colour_note . '</p>' : '' ),
				$key
			);
		}
		$size_note = esc_html__( "A number with px, rem, em or %. Leave empty to use the theme's.", 'performant-table-of-contents' );
		foreach ( array( 'max_width', 'font_size' ) as $key ) {
			self::row(
				$labels[ $key ],
				self::input( 'text', $key, (string) $s[ $key ], 'class="small-text"' ) . ( 'max_width' === $key ? '<p class="description">' . $size_note . '</p>' : '' ),
				$key
			);
		}
	}

	/**
	 * Print one table row; the value is markup already escaped by the helpers.
	 *
	 * @param string $label Row label.
	 * @param string $html  Control markup.
	 * @param string $control Settings key of the single control to label, if any.
	 */
	private static function row( string $label, string $html, string $control = '' ): void {
		$head = '' === $control ? esc_html( $label ) : '<label for="perftoc-' . esc_attr( $control ) . '">' . esc_html( $label ) . '</label>';
		echo '<tr><th scope="row">' . $head . '</th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by escaping helpers.
	}

	/**
	 * A text or number input.
	 *
	 * @param string $type  Input type.
	 * @param string $key   Settings key.
	 * @param string $value Current value.
	 * @param string $extra Fixed attributes (not user input).
	 */
	private static function input( string $type, string $key, string $value, string $extra ): string {
		return sprintf(
			'<input type="%1$s" id="perftoc-%2$s" name="%3$s[%2$s]" value="%4$s" %5$s>',
			esc_attr( $type ),
			esc_attr( $key ),
			esc_attr( self::FIELD ),
			esc_attr( $value ),
			$extra
		);
	}

	/**
	 * One yes/no checkbox.
	 *
	 * @param string $key     Settings key.
	 * @param bool   $checked Current value.
	 */
	private static function single( string $key, bool $checked ): string {
		return sprintf(
			'<input type="checkbox" id="perftoc-%1$s" name="%2$s[%1$s]" value="1"%3$s>',
			esc_attr( $key ),
			esc_attr( self::FIELD ),
			checked( $checked, true, false )
		);
	}

	/**
	 * A group of checkboxes or radios.
	 *
	 * @param string                   $type    checkbox or radio.
	 * @param string                   $name    Settings key.
	 * @param string                   $legend  The group's name, read by screen readers (the row's heading shows it).
	 * @param array<int|string,string> $options Value => label.
	 * @param string[]                 $current Selected values.
	 */
	private static function choices( string $type, string $name, string $legend, array $options, array $current ): string {
		$suffix = 'checkbox' === $type ? '[]' : '';
		$out    = '<fieldset><legend class="screen-reader-text"><span>' . esc_html( $legend ) . '</span></legend>';
		foreach ( $options as $value => $label ) {
			$out .= sprintf(
				'<label><input type="%1$s" name="%2$s[%3$s]%7$s" value="%4$s"%5$s> %6$s</label><br>',
				esc_attr( $type ),
				esc_attr( self::FIELD ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				checked( in_array( (string) $value, $current, true ), true, false ),
				esc_html( $label ),
				$suffix
			);
		}
		return $out . '</fieldset>';
	}
}
