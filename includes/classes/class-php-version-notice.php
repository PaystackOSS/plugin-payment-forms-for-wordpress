<?php
/**
 * Warns administrators when the server runs a vulnerable PHP version.
 *
 * @package    \paystack\payment_forms
 */

namespace paystack\payment_forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PHP version notice class.
 */
class PHP_Version_Notice {

	/**
	 * First patched release per supported minor branch.
	 *
	 * PHP security releases of 17 December 2026; 8.1 and older are end of life with no fix.
	 *
	 * @var array
	 */
	const FIXED_PATCH = array(
		'8.2' => 37,
		'8.3' => 38,
		'8.4' => 29,
		'8.5' => 14,
		'8.6' => 1,
	);

	/**
	 * Construct the class.
	 */
	public function __construct() {
		add_filter( 'site_status_tests', array( $this, 'add_site_health_test' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice' ) );
	}

	/**
	 * Check whether a PHP version is affected.
	 *
	 * @param string $version PHP version string.
	 *
	 * @return bool
	 */
	public static function is_affected( $version ) {
		if ( ! preg_match( '/^(\d+)\.(\d+)(?:\.(\d+))?/', (string) $version, $matches ) ) {
			return false;
		}

		$major = (int) $matches[1];
		$minor = (int) $matches[2];
		$patch = isset( $matches[3] ) ? (int) $matches[3] : 0;

		if ( $major < 8 || ( 8 === $major && $minor < 2 ) ) {
			return true;
		}

		$key = $major . '.' . $minor;

		return isset( self::FIXED_PATCH[ $key ] ) && $patch < self::FIXED_PATCH[ $key ];
	}

	/**
	 * Get the running PHP release, without any distro suffix.
	 *
	 * @return string
	 */
	private static function current_version() {
		return PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION;
	}

	/**
	 * Whether this is a distro build whose security fixes may be backported.
	 *
	 * @return bool
	 */
	private static function is_distro_build() {
		return '' !== PHP_EXTRA_VERSION;
	}

	/**
	 * Whether the running version is affected, ignoring distro backports.
	 *
	 * @return bool
	 */
	private function is_vulnerable() {
		return self::is_affected( self::current_version() ) && apply_filters( 'pff_paystack_php_version_warning', true );
	}

	/**
	 * Whether the admin notice should be shown.
	 *
	 * @return bool
	 */
	private function should_warn() {
		return $this->is_vulnerable() && ! self::is_distro_build();
	}

	/**
	 * Build the warning message.
	 *
	 * @return string
	 */
	private function message() {
		$fixed = array();
		foreach ( self::FIXED_PATCH as $branch => $patch ) {
			$fixed[] = $branch . '.' . $patch;
		}

		return sprintf(
			/* translators: 1: PHP version, 2: list of fixed PHP versions. */
			esc_html__( 'Payment Forms for Paystack: this server runs PHP %1$s, which is missing critical PHP security fixes released on 17 December 2026 (including CVE-2026-151113 and CVE-2026-151070). Ask your hosting provider to upgrade to PHP %2$s or later. If your host backports security fixes to older PHP builds, this warning may not apply.', 'pff-paystack' ),
			esc_html( PHP_VERSION ),
			esc_html( implode( ', ', $fixed ) )
		);
	}

	/**
	 * Add the Site Health test.
	 *
	 * @param array $tests Site Health tests.
	 *
	 * @return array
	 */
	public function add_site_health_test( $tests ) {
		$tests['direct']['pff_paystack_php_version'] = array(
			'label' => esc_html__( 'Payment Forms for Paystack PHP version', 'pff-paystack' ),
			'test'  => array( $this, 'site_health_result' ),
		);

		return $tests;
	}

	/**
	 * Site Health test callback.
	 *
	 * @return array
	 */
	public function site_health_result() {
		$affected = $this->is_vulnerable();
		if ( ! $affected ) {
			$status = 'good';
		} else {
			$status = self::is_distro_build() ? 'recommended' : 'critical';
		}
		$colors = array(
			'good'        => 'blue',
			'recommended' => 'orange',
			'critical'    => 'red',
		);

		return array(
			'label'       => $affected
				? esc_html__( 'PHP version is missing critical security fixes', 'pff-paystack' )
				: esc_html__( 'PHP version includes the December 2026 security fixes', 'pff-paystack' ),
			'status'      => $status,
			'badge'       => array(
				'label' => esc_html__( 'Security', 'pff-paystack' ),
				'color' => $colors[ $status ],
			),
			'description' => '<p>' . ( $affected
				? $this->message()
				: esc_html__( 'This server\'s PHP version includes the PHP security fixes released on 17 December 2026.', 'pff-paystack' ) ) . '</p>',
			'actions'     => sprintf(
				'<p><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
				esc_url( 'https://www.php.net/supported-versions.php' ),
				esc_html__( 'View supported PHP versions', 'pff-paystack' )
			),
			'test'        => 'pff_paystack_php_version',
		);
	}

	/**
	 * Display the admin notice.
	 *
	 * @return void
	 */
	public function admin_notice() {
		if ( ! current_user_can( Settings::get_capability() ) || ! $this->should_warn() ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ( 'plugins' !== $screen->id && 'paystack_form' !== $screen->post_type ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>' . $this->message() . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in message().
	}
}
