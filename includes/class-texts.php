<?php
/**
 * Visitor-facing copy.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

defined( 'ABSPATH' ) || exit;

/**
 * Every visitor string, in one place. English strings are the gettext source; Swedish lives in the .po file.
 */
class Texts {

	/**
	 * Banner and preferences strings.
	 *
	 * @return array<string, string>
	 */
	public static function banner(): array {
		return array(
			'title'           => __( 'We use cookies', 'crumbguard' ),
			'policy_link'     => __( 'Read our cookie policy', 'crumbguard' ),
			'accept_all'      => __( 'Accept all', 'crumbguard' ),
			'reject_all'      => __( 'Reject all', 'crumbguard' ),
			'customize'       => __( 'Customise', 'crumbguard' ),
			'save'            => __( 'Accept selected', 'crumbguard' ),
			'ok'              => __( 'OK', 'crumbguard' ),
			'details'         => __( 'Show details', 'crumbguard' ),
			'not_used'        => __( 'Not used', 'crumbguard' ),
			'not_used_note'   => __( 'This website does not use these cookies right now. If that changes, we will ask you again.', 'crumbguard' ),
			'close'           => __( 'Close', 'crumbguard' ),
			'settings_button' => __( 'Cookie settings', 'crumbguard' ),
			'always_on'       => __( 'Always on', 'crumbguard' ),
			'modal_title'     => __( 'Cookie settings', 'crumbguard' ),
			'modal_intro'     => __( 'Choose which types of cookies you accept. Necessary cookies cannot be switched off because the website does not work without them.', 'crumbguard' ),
		);
	}

	/**
	 * The banner sentence: names the optional types in use, or says only necessary cookies are used.
	 *
	 * @param string[] $optional Optional categories in use, canonical order.
	 * @return string
	 */
	public static function banner_text( array $optional ): string {
		$names = array();
		foreach ( array( 'preferences', 'statistics', 'marketing' ) as $cat ) {
			if ( in_array( $cat, $optional, true ) ) {
				$names[] = self::category_in_sentence( $cat );
			}
		}
		if ( ! $names ) {
			return __( 'We only use necessary cookies, which the website needs to work. They do not need your consent, but you can see which they are.', 'crumbguard' );
		}
		$last = array_pop( $names );
		/* translators: 1: comma-separated cookie types, 2: the last type. */
		$list = $names ? sprintf( __( '%1$s and %2$s', 'crumbguard' ), implode( ', ', $names ), $last ) : $last;
		/* translators: %s: cookie types in use, e.g. "statistics and marketing". */
		return sprintf( __( 'We use necessary cookies to make this website work. With your consent, we also use cookies for %s. You can change or withdraw your consent at any time.', 'crumbguard' ), $list );
	}

	/**
	 * Modal intro.
	 *
	 * @param bool $optional_used Whether any optional category is in use.
	 * @return string
	 */
	public static function modal_intro( bool $optional_used ): string {
		if ( $optional_used ) {
			return self::banner()['modal_intro'];
		}
		return __( 'This website only uses necessary cookies right now. The other types are listed so you can see what is not used.', 'crumbguard' );
	}

	/**
	 * Disclosure label for a category's items.
	 *
	 * @param int $n Number of items.
	 * @return string
	 */
	public static function show_items( int $n ): string {
		/* translators: %d: number of cookies, storage items and external services in a category. */
		return sprintf( __( 'Show which (%d)', 'crumbguard' ), $n );
	}

	/**
	 * Category name.
	 *
	 * @param string $cat Category key.
	 * @return string
	 */
	public static function category_label( string $cat ): string {
		switch ( $cat ) {
			case 'necessary':
				return __( 'Necessary', 'crumbguard' );
			case 'preferences':
				return __( 'Preferences', 'crumbguard' );
			case 'statistics':
				return __( 'Statistics', 'crumbguard' );
			case 'marketing':
				return __( 'Marketing', 'crumbguard' );
			default:
				return __( 'Unclassified', 'crumbguard' );
		}
	}

	/**
	 * Category description for the preferences modal.
	 *
	 * @param string $cat Category key.
	 * @return string
	 */
	public static function category_description( string $cat ): string {
		switch ( $cat ) {
			case 'necessary':
				return __( 'Required for basic functions such as security and remembering your cookie choice.', 'crumbguard' );
			case 'preferences':
				return __( 'Remember your choices, such as language.', 'crumbguard' );
			case 'statistics':
				return __( 'Help us understand how the website is used, through anonymised statistics.', 'crumbguard' );
			case 'marketing':
				return __( 'Used to show relevant ads and embedded content such as YouTube.', 'crumbguard' );
			default:
				return __( 'Cookies that have not yet been classified.', 'crumbguard' );
		}
	}

	/**
	 * "N cookies".
	 *
	 * @param int $n Count.
	 * @return string
	 */
	public static function category_count( int $n ): string {
		/* translators: %d: number of cookies, storage items and external services in a category. */
		return sprintf( _n( '%d item', '%d items', $n, 'crumbguard' ), $n );
	}

	/**
	 * Short label shown after a declaration entry that is not a cookie.
	 *
	 * @param string $type cookie, storage or domain.
	 * @return string Empty for cookies.
	 */
	public static function type_label( string $type ): string {
		if ( 'storage' === $type ) {
			return __( 'Storage', 'crumbguard' );
		}
		if ( 'domain' === $type ) {
			return __( 'External service', 'crumbguard' );
		}
		return '';
	}

	/**
	 * Category as used inside a sentence ("cookies for marketing").
	 *
	 * @param string $cat Category key.
	 * @return string
	 */
	private static function category_in_sentence( string $cat ): string {
		switch ( $cat ) {
			case 'preferences':
				return _x( 'preferences', 'category in a sentence', 'crumbguard' );
			case 'statistics':
				return _x( 'statistics', 'category in a sentence', 'crumbguard' );
			default:
				// Blocked content is never necessary; anything else is treated as marketing.
				return _x( 'marketing', 'category in a sentence', 'crumbguard' );
		}
	}

	/**
	 * Blocked-embed placeholder copy.
	 *
	 * @param string $label    Service name, e.g. YouTube.
	 * @param string $category Category key.
	 * @return array{text:string, accept:string, open:string}
	 */
	public static function placeholder( string $label, string $category ): array {
		$cat = self::category_in_sentence( $category );
		return array(
			/* translators: 1: service name, 2: category in a sentence, e.g. marketing. */
			'text'   => sprintf( __( 'This content comes from %1$s, which uses cookies for %2$s. Accept %2$s cookies to show it.', 'crumbguard' ), $label, $cat ),
			'accept' => __( 'Accept and show', 'crumbguard' ),
			/* translators: %s: service name. */
			'open'   => sprintf( __( 'Open on %s', 'crumbguard' ), $label ),
		);
	}

	/**
	 * Purpose for a cookie with no known purpose.
	 *
	 * @param string $cat Category key.
	 * @return string
	 */
	public static function generic_purpose( string $cat ): string {
		switch ( $cat ) {
			case 'necessary':
				return __( 'Used by the website to provide basic functionality.', 'crumbguard' );
			case 'preferences':
				return __( 'Used by the website to remember your choices.', 'crumbguard' );
			case 'statistics':
				return __( 'Used by the website for statistics.', 'crumbguard' );
			case 'marketing':
				return __( 'Used by the website for marketing.', 'crumbguard' );
			default:
				return __( 'Not yet classified.', 'crumbguard' );
		}
	}

	/**
	 * Cookie policy page sections, plain text.
	 *
	 * @param array $ctx Keys company, email, org_number, count.
	 * @return array<string, array{title:string, body:string}>
	 */
	public static function sections( array $ctx ): array {
		$company = isset( $ctx['company'] ) ? (string) $ctx['company'] : '';
		$email   = isset( $ctx['email'] ) ? (string) $ctx['email'] : '';
		$org     = isset( $ctx['org_number'] ) ? trim( (string) $ctx['org_number'] ) : '';
		$count   = isset( $ctx['count'] ) ? (int) $ctx['count'] : 0;

		$company_full = $company;
		if ( '' !== $org ) {
			/* translators: 1: company name, 2: organisation number. */
			$company_full = sprintf( __( '%1$s (org. no. %2$s)', 'crumbguard' ), $company, $org );
		}

		return array(
			'what'   => array(
				'title' => __( 'What are cookies?', 'crumbguard' ),
				'body'  => __( 'Cookies are small text files that are stored on your device when you visit a website. Some are necessary for the website to work; others are used for statistics or marketing and are only set if you accept them.', 'crumbguard' ),
			),
			'how'    => array(
				/* translators: %1$s: company name. */
				'title' => sprintf( __( 'How %1$s uses cookies', 'crumbguard' ), $company ),
				/* translators: %d: number of cookies. */
				'body'  => sprintf( _n( 'This website uses %d cookie, divided into the categories below. The list is updated automatically when the website is scanned.', 'This website uses %d cookies, divided into the categories below. The list is updated automatically when the website is scanned.', $count, 'crumbguard' ), $count ),
			),
			'manage' => array(
				'title' => __( 'How to manage cookies', 'crumbguard' ),
				'body'  => __( 'You can change your choice at any time using the button below or the cookie settings icon on the website. You can also set your browser to block or delete cookies. Note that some parts of the website may not work correctly if you block necessary cookies.', 'crumbguard' ),
			),
			'legal'  => array(
				'title' => __( 'Legal basis', 'crumbguard' ),
				'body'  => __( 'Necessary cookies are used under the Swedish Electronic Communications Act (2022:482), chapter 9, section 28, and do not require consent. All other cookies are only used with your consent under Article 6(1)(a) of the GDPR.', 'crumbguard' ),
			),
			'rights' => array(
				'title' => __( 'Your rights', 'crumbguard' ),
				/* translators: 1: company name, 2: contact email. */
				'body'  => sprintf( __( 'You can change or withdraw your consent at any time. If you have questions about how we use cookies, contact %1$s at %2$s. You also have the right to lodge a complaint with the Swedish Authority for Privacy Protection (IMY).', 'crumbguard' ), $company_full, $email ),
			),
		);
	}

	/**
	 * Declaration table strings. last_updated keeps its %s for the date.
	 *
	 * @return array<string, string>
	 */
	public static function declaration(): array {
		return array(
			'title'        => __( 'Cookie declaration', 'crumbguard' ),
			/* translators: %s: date. */
			'last_updated' => __( 'Last updated %s', 'crumbguard' ),
			'name'         => __( 'Name', 'crumbguard' ),
			'provider'     => __( 'Provider', 'crumbguard' ),
			'purpose'      => __( 'Purpose', 'crumbguard' ),
			'duration'     => __( 'Duration', 'crumbguard' ),
		);
	}

	/**
	 * "Your consent" box strings. accepted keeps its placeholders for the browser to fill.
	 *
	 * @return array<string, string>
	 */
	public static function consent_box(): array {
		return array(
			'title'      => __( 'Your consent', 'crumbguard' ),
			/* translators: 1: accepted categories, 2: date given, 3: consent ID. */
			'accepted'   => __( 'You have accepted: %1$s. Given %2$s · ID %3$s', 'crumbguard' ),
			'none'       => __( 'You have not made a choice yet.', 'crumbguard' ),
			/* translators: %s: cookie types in use that the visitor did not accept. */
			'declined'   => __( 'Declined: %s.', 'crumbguard' ),
			'withdraw'   => __( 'Withdraw', 'crumbguard' ),
			'change'     => __( 'Change settings', 'crumbguard' ),
			'table_link' => __( 'Change cookie settings', 'crumbguard' ),
		);
	}
}
