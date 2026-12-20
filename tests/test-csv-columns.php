<?php
// Run: php tests/test-csv-columns.php
namespace paystack\payment_forms;

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

class Helpers {
	public static function get_instance() {
		return new self();
	}

	public function get_payments_by_id( $id ) {
		$rows = array();
		foreach ( array(
			'{"City":"Lagos","Name":"Ada"}',
			'{"Name":"Ben","City":"Accra","Note":"a,b"}',
			'[{"display_name":"Name","value":"Cam"},{"display_name":"Name","value":"Lee"}]',
			'{}',
		) as $metadata ) {
			$rows[] = (object) array(
				'email'      => 'test@example.org',
				'amount'     => 10,
				'paid_at'    => '2026-01-01',
				'txn_code'   => 'ref',
				'txn_code_2' => '',
				'metadata'   => $metadata,
			);
		}
		return $rows;
	}
}

function current_user_can() { return true; }
function check_admin_referer() {}
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function get_post() { return (object) array( 'post_type' => 'paystack_form', 'post_title' => 'Test' ); }
function get_post_meta() { return 'NGN'; }
function sanitize_file_name( $name ) { return $name; }

// export_excel exits after streaming the CSV. Check it before bootstrap's completion guard.
register_shutdown_function(
	static function () {
		global $completed, $failures;
		$lines = explode( "\n", trim( ob_get_clean() ) );
		$rows  = array();
		foreach ( $lines as $line ) {
			$rows[] = array_slice( str_getcsv( $line, ',', '"', chr( 92 ) ), 5 );
		}
		check( 'metadata stays under its header', array(
			array( 'City', 'Name', 'Note', 'Name', '' ),
			array( 'Lagos', 'Ada', '', '', '' ),
			array( 'Accra', 'Ben', 'a,b', '', '' ),
			array( '', 'Cam', '', 'Lee', '' ),
			array( '', '', '', '', '' ),
		), $rows );
		$completed = 0 === $failures;
	}
);

require __DIR__ . '/bootstrap.php';
require dirname( __DIR__ ) . '/includes/classes/class-submissions.php';
$_POST['form_id'] = 1;
ob_start();
( new Submissions() )->export_excel();
