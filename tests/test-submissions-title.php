<?php
// Run: php tests/test-submissions-title.php
require __DIR__ . '/bootstrap.php';
require dirname( __DIR__ ) . '/includes/classes/class-submissions.php';

function add_action( $hook, $callback ) {
	$GLOBALS['actions'][ $hook ] = $callback;
}

function add_submenu_page() {
	return $GLOBALS['screen_hook'];
}

function remove_submenu_page() {}

$submissions = new \paystack\payment_forms\Submissions();
$screen_hook = false;
$submissions->register_submissions_page();
check( 'No load callback without access', false, isset( $actions['load-'] ) );

$screen_hook = 'paystack_form_page_submissions';
$title       = null;
$submissions->register_submissions_page();
check( 'Registration leaves other screens alone', null, $title );

$callback = $actions[ 'load-' . $screen_hook ] ?? null;
check( 'Screen callback registered', true, is_callable( $callback ) );
if ( is_callable( $callback ) ) {
	call_user_func( $callback );
}
check( 'Hidden page title', 'Submissions', $title );

echo "$total assertions, $failures failures\n";
$completed = true;
exit( ( $failures > 0 || 4 !== $total ) ? 1 : 0 );
