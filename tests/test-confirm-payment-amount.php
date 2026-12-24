<?php
// Run: php tests/test-confirm-payment-amount.php
require __DIR__ . '/bootstrap.php';

define( 'PFF_PAYSTACK_TABLE', 'paystack_forms_payments' );

class Fake_WPDB {
	public $prefix  = 'wp_';
	public $updates = array();
	public function update( $table, $data, $where ) {
		$this->updates[] = array( $data, $where );
		return 1;
	}
}

require dirname( __DIR__ ) . '/includes/classes/class-confirm-payment.php';

class Testable_Confirm_Payment extends \paystack\payment_forms\Confirm_Payment {
	public function __construct() {}
	public function run( $stored_amount, $data, $meta = array() ) {
		$this->oamount = $stored_amount;
		$this->meta    = array_merge(
			array(
				'recur'             => 'no',
				'usevariableamount' => 0,
				'successmsg'        => 'Thanks',
				'currency'          => 'NGN',
			),
			$meta
		);
		return $this->update_payment_dates( (object) array_merge( array( 'reference' => 'ref1', 'transaction_date' => '2026-12-24' ), $data ) );
	}
}

define( 'EXPECTED', 37 );

// label, stored amount, verify data, expected result.
$cases = array(
	array( 'exact payment', '100', array( 'amount' => 10000, 'requested_amount' => 10000 ), 'success' ),
	array( 'account adds fees at checkout', '100', array( 'amount' => 10153, 'requested_amount' => 10000 ), 'success' ),
	array( 'form fees with decimals', '101.53', array( 'amount' => 10153, 'requested_amount' => 10153 ), 'success' ),
	array( 'form fees and account fees', '101.53', array( 'amount' => 10309, 'requested_amount' => 10153 ), 'success' ),
	array( 'amounts sent as strings', '100', array( 'amount' => '10153', 'requested_amount' => '10000' ), 'success' ),
	array( 'no requested_amount, exact', '100', array( 'amount' => 10000 ), 'success' ),
	array( 'null requested_amount, exact', '100', array( 'amount' => 10000, 'requested_amount' => null ), 'success' ),
	array( 'zero requested_amount, exact', '100', array( 'amount' => 10000, 'requested_amount' => 0 ), 'success' ),
	array( 'cents that floats cannot hold', '20.31', array( 'amount' => 2031, 'requested_amount' => 2031 ), 'success' ),
	array( 'no requested_amount, more paid', '100', array( 'amount' => 10153 ), 'failed' ),
	array( 'customer asked for less', '100', array( 'amount' => 5000, 'requested_amount' => 5000 ), 'failed' ),
	array( 'less asked, fees reach the price', '100', array( 'amount' => 10000, 'requested_amount' => 9850 ), 'failed' ),
	array( 'partial debit', '100', array( 'amount' => 5000, 'requested_amount' => 10000 ), 'failed' ),
	array( 'customer asked for more', '100', array( 'amount' => 10500, 'requested_amount' => 10500 ), 'failed' ),
	array( 'underpaid by kobo', '101.53', array( 'amount' => 10100, 'requested_amount' => 10100 ), 'failed' ),
);

foreach ( $cases as $c ) {
	$wpdb   = new Fake_WPDB();
	$result = ( new Testable_Confirm_Payment() )->run( $c[1], $c[2] );
	check( "$c[0]: result", $c[3], $result['result'] );
	check( "$c[0]: marked paid", 'success' === $c[3] ? 1 : 0, count( $wpdb->updates ) );
}

$wpdb   = new Fake_WPDB();
$result = ( new Testable_Confirm_Payment() )->run( '1500', array( 'amount' => 5000, 'requested_amount' => 5000 ) );
check( 'error is plain text', 'Invalid amount Paid. Amount required is NGN1,500.00', $result['message'] );

// Forms without a fixed price keep recording what was paid.
foreach ( array( array( '0', array() ), array( '100', array( 'recur' => 'plan' ) ), array( '100', array( 'usevariableamount' => 1 ) ) ) as $c ) {
	$wpdb   = new Fake_WPDB();
	$result = ( new Testable_Confirm_Payment() )->run( $c[0], array( 'amount' => 10153, 'requested_amount' => 10000 ), $c[1] );
	check( 'open amount: result', 'success', $result['result'] );
	check( 'open amount: stored', 101.53, $wpdb->updates[0][0]['amount'] );
}

echo "$total assertions, $failures failures\n";
$completed = true;
exit( ( $failures > 0 || EXPECTED !== $total ) ? 1 : 0 );
