<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Admin;

use IopnBrandingPressbooks\Settings;

/**
 * The network settings screen for the header and footer.
 *
 * Registered under Network Admin → Settings, so one configuration covers
 * every book site. The fields and sections follow the Settings API, which is
 * what core's own network screens use, but the save is handled here rather
 * than by `options.php`: that page always calls `update_option()`, which on a
 * network screen writes to whichever blog happens to be current instead of
 * the network. Saving here means one nonce check and one
 * `update_site_option()`, with the same `sanitize_callback` `register_setting()`
 * would have applied.
 */
final class SettingsPage {

	public const SLUG    = 'iopn-branding';
	public const GROUP   = 'iopn_branding_pressbooks_group';
	public const NONCE   = 'iopn_branding_pressbooks_save';
	public const ACTION  = 'iopn_branding_pressbooks_save';

	/**
	 * Add the screen.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_submenu_page(
			'settings.php',
			__( 'IOPN Branding', 'iopn-branding-pressbooks' ),
			__( 'IOPN Branding', 'iopn-branding-pressbooks' ),
			'manage_network_options',
			self::SLUG,
			[ self::class, 'render' ]
		);
	}

	/**
	 * Register the option and the fields.
	 *
	 * @return void
	 */
	public static function register_fields(): void {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ Settings::class, 'sanitize' ],
				'default'           => [],
				'show_in_rest'      => false,
				'description'       => __( 'University of Illinois header and footer settings.', 'iopn-branding-pressbooks' ),
			]
		);

		$sections = [
			'appearance' => __( 'Appearance', 'iopn-branding-pressbooks' ),
			'identity'   => __( 'Site identity', 'iopn-branding-pressbooks' ),
			'footer'     => __( 'Footer links', 'iopn-branding-pressbooks' ),
			'contact'    => __( 'Contact information', 'iopn-branding-pressbooks' ),
			'options'    => __( 'Options', 'iopn-branding-pressbooks' ),
		];

		foreach ( $sections as $id => $title ) {
			add_settings_section(
				'iopn_branding_' . $id,
				$title,
				'__return_false',
				self::SLUG
			);
		}

		foreach ( self::fields() as $name => $field ) {
			add_settings_field(
				'iopn_branding_' . $name,
				$field['label'],
				[ self::class, 'render_field' ],
				self::SLUG,
				'iopn_branding_' . $field['section'],
				[
					'label_for' => 'iopn_branding_' . $name,
					'name'      => $name,
				]
			);
		}
	}

	/**
	 * The screen.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'IOPN Branding', 'iopn-branding-pressbooks' ); ?></h1>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by save().
			if ( isset( $_GET['updated'] ) && 'true' === $_GET['updated'] ) {
				printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Settings saved.', 'iopn-branding-pressbooks' ) );
			}
			?>
			<p class="description">
				<?php esc_html_e( 'The University of Illinois header and footer that appear on every public book site, whatever theme the book uses. These settings apply to the whole network.', 'iopn-branding-pressbooks' ); ?>
			</p>
			<form action="<?php echo esc_url( network_admin_url( 'settings.php?page=' . self::SLUG ) ); ?>" method="post">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php
				wp_nonce_field( self::NONCE );
				do_settings_sections( self::SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save the submitted settings.
	 *
	 * Runs on admin_init, so a successful save can redirect and a failed one
	 * can report why. The submitted array goes through the same sanitize
	 * callback `register_setting()` registered, so nothing unvalidated can
	 * reach the stored option.
	 *
	 * @return void
	 */
	public static function save(): void {
		if ( ! isset( $_POST['action'] ) || self::ACTION !== $_POST['action'] ) {
			return;
		}

		check_admin_referer( self::NONCE );

		if ( ! current_user_can( 'manage_network_options' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized as a whole by Settings::sanitize() below.
		$input = isset( $_POST[ Settings::OPTION ] ) && is_array( $_POST[ Settings::OPTION ] )
			? wp_unslash( $_POST[ Settings::OPTION ] )
			: [];
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		update_site_option( Settings::OPTION, Settings::sanitize( $input ) );

		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => self::SLUG,
					'updated' => 'true',
				],
				network_admin_url( 'settings.php' )
			)
		);
		exit;
	}

	/**
	 * Print one field.
	 *
	 * The field's configuration decides the control, so adding a setting
	 * means adding one entry to fields().
	 *
	 * @param array<string, mixed> $args Passed by add_settings_field().
	 * @return void
	 */
	public static function render_field( array $args ): void {
		$name  = (string) $args['name'];
		$field = self::fields()[ $name ] ?? null;
		if ( null === $field ) {
			return;
		}

		$option   = Settings::OPTION;
		$id       = 'iopn_branding_' . $name;
		$value    = Settings::get( $name );
		$input_id = sprintf( '%1$s[%2$s]', $option, $name );

		switch ( $field['type'] ) {
			case 'radio':
				foreach ( $field['choices'] as $choice_value => $choice_label ) {
					printf(
						'<p><label><input type="radio" name="%1$s" id="%2$s" value="%3$s"%4$s> %5$s</label></p>',
						esc_attr( $input_id ),
						esc_attr( $id . '_' . $choice_value ),
						esc_attr( $choice_value ),
						checked( $value, $choice_value, false ),
						esc_html( $choice_label )
					);
				}
				break;

			case 'checkbox':
				printf(
					'<label><input type="checkbox" name="%1$s" id="%2$s" value="1"%3$s> %4$s</label>',
					esc_attr( $input_id ),
					esc_attr( $id ),
					checked( (bool) $value, true, false ),
					esc_html( $field['checkbox_label'] ?? '' )
				);
				break;

			case 'textarea':
				printf(
					'<textarea name="%1$s" id="%2$s" rows="%3$d" class="large-text code">%4$s</textarea>',
					esc_attr( $input_id ),
					esc_attr( $id ),
					(int) ( $field['rows'] ?? 8 ),
					esc_textarea( (string) $value )
				);
				break;

			case 'email':
				printf(
					'<input type="email" name="%1$s" id="%2$s" value="%3$s" class="regular-text">',
					esc_attr( $input_id ),
					esc_attr( $id ),
					esc_attr( (string) $value )
				);
				break;

			case 'url':
				printf(
					'<input type="url" name="%1$s" id="%2$s" value="%3$s" class="regular-text code">',
					esc_attr( $input_id ),
					esc_attr( $id ),
					esc_attr( (string) $value )
				);
				break;

			default:
				printf(
					'<input type="text" name="%1$s" id="%2$s" value="%3$s" class="regular-text">',
					esc_attr( $input_id ),
					esc_attr( $id ),
					esc_attr( (string) $value )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
		}
	}

	/**
	 * Every field on the screen.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function fields(): array {
		return [
			'brandMode'       => [
				'section'     => 'appearance',
				'label'       => __( 'Header and footer', 'iopn-branding-pressbooks' ),
				'type'        => 'radio',
				'choices'     => [
					Settings::MODE_TOOLKIT => __( 'Illinois Web Toolkit components (recommended)', 'iopn-branding-pressbooks' ),
					Settings::MODE_STATIC  => __( 'Plain markup served by this plugin', 'iopn-branding-pressbooks' ),
					Settings::MODE_NONE    => __( 'Do not add a header or footer', 'iopn-branding-pressbooks' ),
				],
				'description' => __( 'The Toolkit version is the university\'s current header and footer. Plain markup is drawn by this plugin and needs no JavaScript. Choose neither to leave the theme in charge.', 'iopn-branding-pressbooks' ),
			],
			'staticThemes'    => [
				'section'     => 'appearance',
				'label'       => __( 'Themes that always use plain markup', 'iopn-branding-pressbooks' ),
				'type'        => 'text',
				'description' => __( 'Comma-separated theme directory names. With the Toolkit selected above, sites using these themes get the plain header and footer instead, because these themes reduce the root font size and shrink the Toolkit\'s text.', 'iopn-branding-pressbooks' ),
			],
			'siteName'        => [
				'section'     => 'identity',
				'label'       => __( 'Site name', 'iopn-branding-pressbooks' ),
				'type'        => 'text',
				'description' => __( 'The name shown next to the parent unit in the header, and in the footer. It does not have to match any book title.', 'iopn-branding-pressbooks' ),
			],
			'siteUrl'         => [
				'section'     => 'identity',
				'label'       => __( 'Site URL', 'iopn-branding-pressbooks' ),
				'type'        => 'url',
			],
			'useSiteTitle'    => [
				'section'        => 'identity',
				'label'          => __( 'Site name', 'iopn-branding-pressbooks' ),
				'type'           => 'checkbox',
				'checkbox_label' => __( 'Use each site\'s own title as the site name', 'iopn-branding-pressbooks' ),
				'description'    => __( 'When selected, each site shows its own title here and the site name above is only a fallback. A book site uses its network site title, so it does not follow the book\'s title.', 'iopn-branding-pressbooks' ),
			],
			'showSiteMark'    => [
				'section'        => 'identity',
				'label'          => __( 'Wordmark', 'iopn-branding-pressbooks' ),
				'type'           => 'checkbox',
				'checkbox_label' => __( 'Show the IOPN wordmark in place of the site name', 'iopn-branding-pressbooks' ),
				'description'    => __( 'The wordmark\'s alternative text is the site name, so screen readers still announce it.', 'iopn-branding-pressbooks' ),
			],
			'primaryUnitName' => [
				'section' => 'identity',
				'label'   => __( 'Parent unit name', 'iopn-branding-pressbooks' ),
				'type'    => 'text',
			],
			'primaryUnitUrl'  => [
				'section' => 'identity',
				'label'   => __( 'Parent unit URL', 'iopn-branding-pressbooks' ),
				'type'    => 'url',
			],
			'footerLinks'     => [
				'section'     => 'footer',
				'label'       => __( 'Footer link columns', 'iopn-branding-pressbooks' ),
				'type'        => 'textarea',
				'rows'        => 18,
				'description' => __( 'One entry per line. Start a column with "# Heading", then add one "Link label | https://example.edu/page" per line. Only http, https and mailto addresses are accepted.', 'iopn-branding-pressbooks' ),
			],
			'socialLinks'     => [
				'section'     => 'footer',
				'label'       => __( 'Social media links', 'iopn-branding-pressbooks' ),
				'type'        => 'textarea',
				'rows'        => 6,
				'description' => __( 'One "Link label | https://example.edu/page" per line. Naming the label after a service the Campus Toolkit knows — Bluesky, Facebook, Flickr, GitHub, Instagram, LinkedIn, Mastodon, Pinterest, Reddit, Snapchat, Spotify, Threads, TikTok, Twitter, Weibo, WhatsApp, X, Yelp or YouTube — shows its icon instead of its text.', 'iopn-branding-pressbooks' ),
			],
			'contactSource'   => [
				'section'     => 'contact',
				'label'       => __( 'Contact details', 'iopn-branding-pressbooks' ),
				'type'        => 'radio',
				'choices'     => [
					Settings::CONTACT_LIBRARY => __( 'University Library', 'iopn-branding-pressbooks' ),
					Settings::CONTACT_CUSTOM  => __( 'Custom details', 'iopn-branding-pressbooks' ),
				],
				'description' => __( 'The University Library option shows the Library\'s own address, telephone number and social media accounts, and ignores the fields below.', 'iopn-branding-pressbooks' ),
			],
			'contactAddress'  => [
				'section'     => 'contact',
				'label'       => __( 'Mailing address', 'iopn-branding-pressbooks' ),
				'type'        => 'textarea',
				'rows'        => 3,
				'description' => __( 'One line per line of the address. Leave empty to omit the address.', 'iopn-branding-pressbooks' ),
			],
			'contactEmail'    => [
				'section' => 'contact',
				'label'   => __( 'Email', 'iopn-branding-pressbooks' ),
				'type'    => 'email',
			],
			'contactPhone'    => [
				'section' => 'contact',
				'label'   => __( 'Telephone', 'iopn-branding-pressbooks' ),
				'type'    => 'text',
			],
			'favicon'         => [
				'section'     => 'options',
				'label'       => __( 'Favicon', 'iopn-branding-pressbooks' ),
				'type'        => 'radio',
				'choices'     => [
					Settings::FAVICON_ILLINOIS => __( 'University of Illinois', 'iopn-branding-pressbooks' ),
					Settings::FAVICON_IOPN     => __( 'IOPN', 'iopn-branding-pressbooks' ),
					Settings::FAVICON_NONE     => __( 'Leave the theme\'s favicon', 'iopn-branding-pressbooks' ),
				],
				'description' => __( 'The book theme usually sets the favicon. Choose one here to replace it on every public page.', 'iopn-branding-pressbooks' ),
			],
			'cookieConsent'   => [
				'section'        => 'options',
				'label'          => __( 'Cookie preferences', 'iopn-branding-pressbooks' ),
				'type'           => 'checkbox',
				'checkbox_label' => __( 'Offer the campus cookie preferences', 'iopn-branding-pressbooks' ),
				'description'    => __( 'Lets the university footer add its OneTrust cookie preferences button.', 'iopn-branding-pressbooks' ),
			],
			'showOnPrivate'   => [
				'section'        => 'options',
				'label'          => __( 'Private books', 'iopn-branding-pressbooks' ),
				'type'           => 'checkbox',
				'checkbox_label' => __( 'Add the header and footer to books that are not public', 'iopn-branding-pressbooks' ),
				'description'    => __( 'By default a book that is not visible to the public keeps its theme unadorned, so private drafts can be reviewed as they will be published.', 'iopn-branding-pressbooks' ),
			],
		];
	}
}
