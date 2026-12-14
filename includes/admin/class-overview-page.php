<?php
/**
 * Overview page: scan results and the review flow.
 *
 * @package Crumbguard
 */

namespace Crumbguard\Admin;

use Crumbguard\Item_Repository;
use Crumbguard\Library;
use Crumbguard\Settings;
use Crumbguard\Texts;

defined( 'ABSPATH' ) || exit;

/**
 * Overview screen and its admin-post handlers.
 */
class Overview_Page {

	/**
	 * Item repository.
	 *
	 * @var Item_Repository
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param Item_Repository|null $repository Repository.
	 */
	public function __construct( ?Item_Repository $repository = null ) {
		$this->repository = $repository ? $repository : new Item_Repository();
	}

	/**
	 * Hook the handlers.
	 */
	public function register(): void {
		add_action( 'admin_post_crumbguard_save_item', array( $this, 'handle_save_item' ) );
		add_action( 'admin_post_crumbguard_delete_item', array( $this, 'handle_delete_item' ) );
	}

	/**
	 * Bad request.
	 */
	private function bad_request(): void {
		wp_die( esc_html__( 'Invalid request.', 'crumbguard' ), '', array( 'response' => 400 ) );
	}

	/**
	 * Sanitised POST values, after the nonce was verified by Menu::authorize().
	 *
	 * @return array
	 */
	private function posted(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in Menu::authorize().
		$text = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$area = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$data = array(
			'id'         => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0,
			'category'   => sanitize_key( $text( 'category' ) ),
			'purpose_sv' => $area( 'purpose_sv' ),
			'purpose_en' => $area( 'purpose_en' ),
		);
		// phpcs:enable
		return $data;
	}

	/**
	 * Save-item handler.
	 */
	public function handle_save_item(): void {
		Menu::authorize( 'crumbguard_save_item' );
		if ( ! $this->save_item( $this->posted() ) ) {
			$this->bad_request();
		}
		Menu::redirect( Menu::SLUG );
	}

	/**
	 * Delete-item handler.
	 */
	public function handle_delete_item(): void {
		Menu::authorize( 'crumbguard_delete_item' );
		$data = $this->posted();
		if ( ! $this->delete_item( $data['id'] ) ) {
			$this->bad_request();
		}
		Menu::redirect( Menu::SLUG );
	}

	/**
	 * Purpose override in storage form: array( sv, en ), or null when both are empty.
	 *
	 * @param array $data Posted data.
	 * @return array|null
	 */
	private static function purpose( array $data ): ?array {
		$sv = isset( $data['purpose_sv'] ) ? trim( (string) $data['purpose_sv'] ) : '';
		$en = isset( $data['purpose_en'] ) ? trim( (string) $data['purpose_en'] ) : '';
		if ( '' === $sv && '' === $en ) {
			return null;
		}
		return array(
			'sv' => $sv,
			'en' => $en,
		);
	}

	/**
	 * Classify an item.
	 *
	 * @param array $data Sanitised data: id, category, purpose_sv, purpose_en.
	 * @return bool False for an unknown item or category.
	 */
	public function save_item( array $data ): bool {
		$id       = isset( $data['id'] ) ? (int) $data['id'] : 0;
		$category = isset( $data['category'] ) ? (string) $data['category'] : '';
		$row      = $id > 0 ? $this->repository->get( $id ) : null;
		if ( ! $row || ! in_array( $category, Item_Repository::CATEGORIES, true ) ) {
			return false;
		}
		// The source is left alone: a declared scan row counts as human-chosen for later scans.
		$this->repository->update(
			$id,
			array(
				'category'         => $category,
				'status'           => 'unclassified' === $category ? 'needs_review' : 'declared',
				'purpose_override' => self::purpose( $data ),
			)
		);
		$this->refresh_categories();
		return true;
	}

	/**
	 * Delete a manual item.
	 *
	 * @param int $id Item id.
	 * @return bool False when the item is missing or not manual.
	 */
	public function delete_item( int $id ): bool {
		$row = $this->repository->get( $id );
		if ( ! $row || 'manual' !== $row['source'] ) {
			return false;
		}
		$this->repository->delete( $id );
		$this->refresh_categories();
		return true;
	}

	/**
	 * Keep categories_in_use current, and ask visitors again when a new category appears.
	 */
	private function refresh_categories(): void {
		$in_use = Item_Repository::categories_in_use( $this->repository->all() );
		$stored = Settings::get( 'categories_in_use' );
		if ( array_diff( $in_use, is_array( $stored ) ? $stored : array() ) ) {
			Settings::set( 'consent_version', (int) Settings::get( 'consent_version' ) + 1 );
		}
		Settings::set( 'categories_in_use', $in_use );
		/** Fires when blocking rules, categories or banner settings change. */
		do_action( 'crumbguard_rules_changed' );
	}

	/**
	 * Services and domains that wait for consent: distinct non-necessary library services seen in the
	 * items (by service_id) plus reviewed non-necessary domain rows with no service.
	 *
	 * @param array[] $items Item rows.
	 * @return string[] Labels.
	 */
	public static function blocked_labels( array $items ): array {
		$library = Library::from_file();
		$labels  = array();
		foreach ( $items as $row ) {
			if ( in_array( $row['category'], array( 'necessary', 'unclassified' ), true ) ) {
				continue;
			}
			if ( ! empty( $row['service_id'] ) ) {
				$service                             = $library->service( (string) $row['service_id'] );
				$labels[ 's:' . $row['service_id'] ] = $service && ! empty( $service['label'] ) ? (string) $service['label'] : (string) $row['service_id'];
			} elseif ( 'domain' === $row['type'] && 'declared' === $row['status'] ) {
				$labels[ 'd:' . $row['name'] ] = (string) $row['name'];
			}
		}
		return array_values( $labels );
	}

	/**
	 * Site-relative paths of an item's pages: the first two, then how many more.
	 *
	 * @param array $row Item row.
	 * @return string
	 */
	private static function where( array $row ): string {
		$paths = array();
		foreach ( isset( $row['pages'] ) && is_array( $row['pages'] ) ? $row['pages'] : array() as $url ) {
			$path    = wp_parse_url( (string) $url, PHP_URL_PATH );
			$paths[] = is_string( $path ) && '' !== $path ? $path : '/';
		}
		$paths = array_values( array_unique( $paths ) );
		if ( array() === $paths ) {
			return __( 'the site', 'crumbguard' );
		}
		$shown = implode( ', ', array_slice( $paths, 0, 2 ) );
		$more  = count( $paths ) - 2;
		/* translators: 1: page paths, 2: number of further pages. */
		return $more > 0 ? sprintf( _n( '%1$s and %2$d more page', '%1$s and %2$d more pages', $more, 'crumbguard' ), $shown, $more ) : $shown;
	}

	/**
	 * Plain-language guidance for an item the plugin cannot classify.
	 *
	 * @param array $row  Item row.
	 * @param bool  $leak Whether it was set before the visitor chose.
	 * @return string
	 */
	public static function decision_text( array $row, bool $leak ): string {
		$where = self::where( $row );
		if ( 'domain' === $row['type'] ) {
			/* translators: 1: host name, 2: page paths. */
			return sprintf( __( 'We do not recognise %1$s. It is loaded on %2$s. If it is part of how the site works (a form, a map, a booking or a payment), choose Necessary. If it measures visits, choose Statistics. If it shows ads or tracks visitors for marketing, choose Marketing. Any choice other than Necessary keeps it blocked until the visitor accepts that category. Not sure? Ask whoever added it to the site.', 'crumbguard' ), $row['name'], $where );
		}
		$who = ! empty( $row['third_party'] )
			/* translators: %s: page paths. */
			? sprintf( __( 'Set by an outside service on %s', 'crumbguard' ), $where )
			/* translators: %s: page paths. */
			: sprintf( __( 'Set by the site itself on %s', 'crumbguard' ), $where );
		$when = $leak ? __( 'before the visitor has made a choice', 'crumbguard' ) : __( 'after the visitor has made a choice', 'crumbguard' );
		/* translators: 1: who sets it and where, 2: when it is set. */
		return sprintf( __( '%1$s, %2$s. If the site needs it to work (logging in, a shopping cart, a form), choose Necessary. If it remembers the visitor\'s choices, choose Preferences. If it measures visits, choose Statistics. If it is used for ads, choose Marketing. The plugin does not block it: the category only decides where it is listed on the cookie page. Not sure? Ask whoever built the feature on that page.', 'crumbguard' ), $who, $when );
	}

	/**
	 * What to do about a cookie that a non-necessary service sets before consent.
	 *
	 * @param array  $row  Item row.
	 * @param string $page Page where it was seen.
	 * @return string
	 */
	public static function leak_text( array $row, string $page ): string {
		$path = wp_parse_url( $page, PHP_URL_PATH );
		/* translators: 1: cookie name, 2: page path, 3: category name, 4: category key. */
		return sprintf( __( '%1$s is set before the visitor has made a choice, on %2$s. It belongs to %3$s, so it must wait for consent. The script that sets it is usually added outside the plugin\'s reach: hard-coded in the theme, in a page builder\'s custom code or in Google Tag Manager. Add data-crumbguard-category="%4$s" to that script tag, or move it where the plugin can block it, then scan again.', 'crumbguard' ), $row['name'], is_string( $path ) && '' !== $path ? $path : '/', Texts::category_label( (string) $row['category'] ), (string) $row['category'] );
	}

	/**
	 * Render the page.
	 */
	public function render(): void {
		$items     = $this->repository->all();
		$last      = Settings::get( 'last_scan' );
		$last      = is_array( $last ) ? $last : array();
		$pages     = isset( $last['pages'] ) ? (int) $last['pages'] : 0;
		$failed    = isset( $last['failed'] ) ? (int) $last['failed'] : 0;
		$leaks     = array();
		$leak_page = array();
		foreach ( isset( $last['leaks'] ) && is_array( $last['leaks'] ) ? $last['leaks'] : array() as $leak ) {
			if ( is_array( $leak ) && isset( $leak['name'] ) ) {
				$leaks[ (string) $leak['name'] ] = true;
				if ( ! isset( $leak_page[ $leak['name'] ] ) ) {
					$leak_page[ $leak['name'] ] = isset( $leak['page'] ) ? (string) $leak['page'] : '';
				}
			}
		}
		$counts = $this->repository->counts();
		$when   = '';
		if ( ! empty( $last['time'] ) && strtotime( (string) $last['time'] ) ) {
			$when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( (string) $last['time'] ) );
		}
		$blocked   = self::blocked_labels( $items );
		$decisions = array();
		$leak_rows = array();
		$groups    = array();
		foreach ( $items as $row ) {
			// Leaks are recorded for cookies by name; a cookie now marked Necessary may be set before consent.
			$leak = isset( $leaks[ $row['name'] ] ) && 'cookie' === $row['type'] && 'necessary' !== $row['category'];
			if ( 'needs_review' === $row['status'] ) {
				$decisions[] = array(
					'row'  => $row,
					'text' => self::decision_text( $row, $leak ),
				);
				continue;
			}
			if ( $leak ) {
				$leak_rows[] = array(
					'row'  => $row,
					'text' => self::leak_text( $row, $leak_page[ $row['name'] ] ),
				);
			}
			$groups[ $row['category'] ][] = $row;
		}
		$ordered = array();
		foreach ( Item_Repository::CATEGORIES as $category ) {
			if ( ! empty( $groups[ $category ] ) ) {
				$ordered[ $category ] = $groups[ $category ];
			}
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only flags set by redirects.
		$view = array(
			'has_scan'     => ! empty( $last ),
			'live'         => Settings::is_live(),
			'scan_failed'  => ! empty( $last ) && ( ! empty( $last['all_failed'] ) || ( $pages > 0 && $failed >= $pages ) ),
			'pages'        => $pages,
			'failed'       => $failed,
			'when'         => $when,
			'declared'     => $counts['declared'],
			'needs_review' => count( $decisions ),
			'blocked'      => $blocked,
			'leak_count'   => count( $leak_rows ),
			'decisions'    => $decisions,
			'leak_rows'    => $leak_rows,
			'groups'       => $ordered,
			'rescan'       => (bool) Settings::get( 'rescan_recommended' ),
			'library_ok'   => Library::is_available(),
			'updated'      => isset( $_GET['updated'] ),
		);
		// phpcs:enable
		Menu::render( 'overview', $view );
	}
}
