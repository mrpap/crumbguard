<?php
/**
 * Cookie declaration renderer.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the declaration table and the full cookie policy page.
 *
 * Output is identical for every visitor, so full-page caches stay correct.
 */
class Declaration {

	const SECTIONS = array( 'what', 'how', 'manage', 'legal', 'rights', 'consent' );

	/**
	 * Groups for the declaration table.
	 *
	 * @param string       $lang    sv or en.
	 * @param Library|null $library Library, default the bundled file.
	 * @return array[] Each: key, label, description, count, rows (name, provider, purpose, duration).
	 */
	public static function groups( string $lang, ?Library $library = null ): array {
		$library = $library ? $library : Library::from_file();
		$lang    = in_array( $lang, Language::SUPPORTED, true ) ? $lang : Language::FALLBACK;
		$out     = array();
		foreach ( ( new Item_Repository() )->declared_grouped() as $category => $items ) {
			$rows = array();
			foreach ( $items as $item ) {
				$domain = 'domain' === $item['type'];
				$rows[] = array(
					'name'     => (string) $item['name'],
					'type'     => (string) $item['type'],
					'provider' => isset( $item['provider'] ) ? (string) $item['provider'] : '',
					'purpose'  => self::purpose( $item, $category, $lang, $library ),
					'duration' => $domain ? '' : Duration::label( Duration::decode( isset( $item['duration'] ) ? $item['duration'] : null ) ),
				);
			}
			$out[] = array(
				'key'         => $category,
				'label'       => Texts::category_label( $category ),
				'description' => Texts::category_description( $category ),
				'count'       => count( $rows ),
				'rows'        => $rows,
			);
		}
		return $out;
	}

	/**
	 * Purpose: override in language, override in English, library, generic.
	 *
	 * @param array   $item     Item row.
	 * @param string  $category Category key.
	 * @param string  $lang     Language.
	 * @param Library $library  Library.
	 * @return string
	 */
	private static function purpose( array $item, string $category, string $lang, Library $library ): string {
		$override = isset( $item['purpose_override'] ) && is_array( $item['purpose_override'] ) ? $item['purpose_override'] : array();
		foreach ( array( $lang, 'en' ) as $code ) {
			if ( ! empty( $override[ $code ] ) && is_string( $override[ $code ] ) ) {
				return $override[ $code ];
			}
		}
		$cookie = null;
		if ( ! empty( $item['service_id'] ) ) {
			$service = $library->service( (string) $item['service_id'] );
			if ( $service ) {
				foreach ( $service['cookies'] as $candidate ) {
					if ( isset( $candidate['name'] ) && $candidate['name'] === $item['name'] ) {
						$cookie = $candidate;
						break;
					}
				}
			}
		}
		if ( null === $cookie ) {
			$hit    = $library->match_cookie( (string) $item['name'], (string) $item['type'] );
			$cookie = $hit ? $hit['cookie'] : null;
		}
		if ( $cookie ) {
			$purpose = $library->purpose( $cookie, $lang );
			if ( '' !== $purpose ) {
				return $purpose;
			}
		}
		return Texts::generic_purpose( $category );
	}

	/**
	 * Full cookie policy page, as a string.
	 *
	 * @param array $args sections: map of section key => bool (default all true).
	 * @return string HTML.
	 */
	public static function render_full_page( array $args = array() ): string {
		ob_start();
		self::print_full_page( $args );
		return (string) ob_get_clean();
	}

	/**
	 * Print the full cookie policy page. The templates escape every value as they print it.
	 *
	 * @param array $args sections: map of section key => bool (default all true).
	 */
	public static function print_full_page( array $args = array() ): void {
		$show = array();
		foreach ( self::SECTIONS as $key ) {
			$show[ $key ] = ! isset( $args['sections'][ $key ] ) || (bool) $args['sections'][ $key ];
		}
		// Before the first scan consent.js is not loaded, so the consent box would be dead buttons.
		$show['consent'] = $show['consent'] && Settings::is_live();
		$lang            = Language::current();
		$groups          = self::groups( $lang );
		$count           = 0;
		foreach ( $groups as $group ) {
			// The sentence says "cookies", so storage items and external services are not counted.
			$count += count( wp_list_filter( $group['rows'], array( 'type' => 'cookie' ) ) );
		}
		$sections = Texts::sections(
			array(
				'company'    => (string) Settings::get( 'company_name' ),
				'email'      => (string) Settings::get( 'contact_email' ),
				'org_number' => (string) Settings::get( 'org_number' ),
				'count'      => $count,
			)
		);

		$crumbguard_data = array(
			'show'        => $show,
			'sections'    => $sections,
			'table'       => self::table_data( $groups, false ),
			'consent'     => Texts::consent_box(),
			'declaration' => Texts::declaration(),
			'style'       => Banner::accent_vars(),
		);

		self::print_template( 'full-page.php', $crumbguard_data );
	}

	/**
	 * Declaration table only, as a string.
	 *
	 * @param array $args settings_link: bool.
	 * @return string HTML.
	 */
	public static function render_table( array $args = array() ): string {
		ob_start();
		self::print_table( $args );
		return (string) ob_get_clean();
	}

	/**
	 * Print the declaration table only.
	 *
	 * @param array $args settings_link: bool.
	 */
	public static function print_table( array $args = array() ): void {
		self::print_template(
			'cookies-table.php',
			array(
				'table' => self::table_data( self::groups( Language::current() ), ! empty( $args['settings_link'] ) ),
				'style' => Banner::accent_vars(),
			)
		);
	}

	/**
	 * Print the declaration tables (templates/cookies-table-inner.php); called from the templates.
	 *
	 * @param array $crumbguard_data Prepared by table_data().
	 */
	public static function print_table_inner( array $crumbguard_data ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- $crumbguard_data is read by the template.
		include CRUMBGUARD_PATH . 'templates/cookies-table-inner.php';
	}

	/**
	 * Print a section body, escaped. In the rights section the contact address becomes a mailto link.
	 *
	 * @param string $key  Section key.
	 * @param string $body Plain text body.
	 */
	public static function print_body( string $key, string $body ): void {
		$email = trim( (string) Settings::get( 'contact_email' ) );
		$parts = ( 'rights' === $key && is_email( $email ) ) ? explode( $email, $body, 2 ) : array( $body );
		echo esc_html( $parts[0] );
		if ( 2 === count( $parts ) ) {
			printf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $email, array( 'mailto' ) ), esc_html( $email ) );
			echo esc_html( $parts[1] );
		}
	}

	/**
	 * Data for the declaration markup: heading, last updated and one table per group.
	 *
	 * @param array $groups        Groups.
	 * @param bool  $settings_link Whether to add the settings link.
	 * @return array
	 */
	private static function table_data( array $groups, bool $settings_link ): array {
		return array(
			'groups'        => $groups,
			'texts'         => Texts::declaration(),
			'updated'       => self::last_updated(),
			'settings_link' => $settings_link && Settings::is_live() ? Texts::consent_box()['table_link'] : '',
		);
	}

	/**
	 * "Last updated" label, or '' when never scanned.
	 *
	 * @return string
	 */
	private static function last_updated(): string {
		$scan = Settings::get( 'last_scan' );
		$time = is_array( $scan ) && ! empty( $scan['time'] ) ? strtotime( (string) $scan['time'] ) : false;
		if ( ! $time ) {
			return '';
		}
		return sprintf( Texts::declaration()['last_updated'], date_i18n( get_option( 'date_format' ), $time ) );
	}

	/**
	 * Print a template with data, enqueueing the stylesheet.
	 *
	 * @param string $file            Template file under templates/.
	 * @param array  $crumbguard_data Data.
	 */
	private static function print_template( string $file, array $crumbguard_data ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $crumbguard_data is read by the template.
		wp_enqueue_style( 'crumbguard-declaration', CRUMBGUARD_URL . 'assets/css/declaration.css', array(), CRUMBGUARD_VERSION );
		include CRUMBGUARD_PATH . 'templates/' . $file;
	}
}
