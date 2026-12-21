<?php
/**
 * Plugin Description Template
 *
 * Printed by Github_Updater in the "View details" panel, which allows only basic HTML.
 *
 * @package Quick_2FA
 * @since 1.11.0
 */

namespace Quick_2FA;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$quick2fa_docs_url = 'https://github.com/' . UPDATER_GITHUB_REPO . '/tree/master/docs';

printf(
	'<p>%s</p>',
	esc_html__( 'Quick 2FA adds a second step to WordPress admin logins. After entering their password, a user is sent a short code by email and must type it in before the admin area loads. There is no authenticator app to set up and no third-party service involved.', 'quick-2fa' )
);

printf( '<h4>%s</h4>', esc_html__( 'What it does', 'quick-2fa' ) );

$quick2fa_features = array(
	__( 'Asks every user for a code, or only the roles you choose.', 'quick-2fa' ),
	__( 'Remembers trusted devices, so people are not asked for a code at every login. Changing a password revokes all of that user\'s trusted devices.', 'quick-2fa' ),
	sprintf(
		/* translators: %d: number of wrong codes that locks an account */
		_n( 'Locks an account after %d wrong code. You can also lock and unlock accounts from the Users screen.', 'Locks an account after %d wrong codes. You can also lock and unlock accounts from the Users screen.', RATE_LIMIT_VERIFICATION_MAX, 'quick-2fa' ),
		RATE_LIMIT_VERIFICATION_MAX
	),
	__( 'Reminds users to change an old password.', 'quick-2fa' ),
	__( 'Records each user\'s last login, and keeps a log of security events such as codes sent and accounts locked.', 'quick-2fa' ),
	__( 'Includes WP-CLI commands for checking accounts, locking them all in an emergency, and turning 2FA off if emails stop arriving.', 'quick-2fa' ),
);

echo '<ul>';
foreach ( $quick2fa_features as $quick2fa_feature ) {
	printf( '<li>%s</li>', esc_html( $quick2fa_feature ) );
}
echo '</ul>';

printf( '<h4>%s</h4>', esc_html__( 'Before you start', 'quick-2fa' ) );

printf(
	'<p>%s</p>',
	esc_html__( 'Codes are sent by email, so check that your site can send email reliably before you rely on it.', 'quick-2fa' )
);

printf(
	'<p>%s</p>',
	esc_html__( 'The REST API, WP-CLI, AJAX, cron, XML-RPC and Application Passwords are not asked for a code, so existing integrations keep working.', 'quick-2fa' )
);

printf( '<p><a href="%s">%s</a></p>', esc_url( $quick2fa_docs_url ), esc_html__( 'Read the documentation', 'quick-2fa' ) );
