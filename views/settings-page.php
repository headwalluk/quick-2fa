<?php
/**
 * Settings Page Template
 *
 * @package Quick_2FA
 * @since 1.0.0
 *
 * Variables available in this template:
 * @var string $mode                                Current 2FA mode
 * @var array  $protected_roles                     Array of protected role slugs
 * @var int    $verification_period                 Verification period in days
 * @var int    $code_length                         Verification code length
 * @var int    $code_expiry                         Code expiry in minutes
 * @var string $email_from_name                     Email from name
 * @var string $email_from_address                  Email from address
 * @var string $email_subject                       Email subject
 * @var bool   $password_reminders_enabled          Whether password reminders are enabled
 * @var int    $password_reminder_period            Password reminder period in days
 * @var int    $password_reminder_cooldown          Cooldown between reminders in days
 * @var int    $trusted_device_expiry               Trusted device expiry in days
 * @var int    $lockout_duration                    Account lockout duration in minutes
 * @var array  $all_roles                           All WordPress roles
 * @var array  $field_bounds                        Each numeric field's 'min' and 'max', keyed like the value variables
 * @var string $const_settings_group                SETTINGS_GROUP constant value
 * @var string $const_option_mode                   OPTION_MODE constant value
 * @var string $const_option_protected_roles        OPTION_PROTECTED_ROLES constant value
 * @var string $const_option_verification_period    OPTION_VERIFICATION_PERIOD constant value
 * @var string $const_option_code_length            OPTION_CODE_LENGTH constant value
 * @var string $const_option_code_expiry            OPTION_CODE_EXPIRY constant value
 * @var string $const_option_email_from_name        OPTION_EMAIL_FROM_NAME constant value
 * @var string $const_option_email_from_address     OPTION_EMAIL_FROM_ADDRESS constant value
 * @var string $const_option_email_subject          OPTION_EMAIL_SUBJECT constant value
 * @var string $const_option_password_reminders_enabled    OPTION_PASSWORD_REMINDERS_ENABLED constant value
 * @var string $const_option_password_reminder_period      OPTION_PASSWORD_REMINDER_PERIOD constant value
 * @var string $const_option_password_reminder_cooldown    OPTION_PASSWORD_REMINDER_COOLDOWN constant value
 * @var string $const_option_trusted_device_expiry         OPTION_TRUSTED_DEVICE_EXPIRY constant value
 * @var string $const_option_lockout_duration              OPTION_LOCKOUT_DURATION constant value
 * @var bool   $delete_data_on_uninstall                   Whether uninstalling deletes all plugin data
 * @var string $const_option_delete_data_on_uninstall      OPTION_DELETE_DATA_ON_UNINSTALL constant value
 * @var bool   $abilities_enabled                          Whether the Abilities API queries are registered
 * @var bool   $is_abilities_api_available                 Whether this WordPress has the Abilities API (6.9+)
 * @var string $const_option_abilities_enabled             OPTION_ABILITIES_ENABLED constant value
 * @var string $const_mode_all                      MODE_ALL constant value
 * @var string $const_mode_roles                    MODE_ROLES constant value
 * @var string $const_mode_disabled                 MODE_DISABLED constant value
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

echo '<div class="wrap">';
printf( '<h1>%s</h1>', esc_html( get_admin_page_title() ) );

echo '<form method="post" action="options.php">';
settings_fields( $const_settings_group );

echo '<table class="form-table" role="presentation"><tbody>';

echo '<tr><th scope="row"><label>' . esc_html__( '2FA Mode', 'quick-2fa' ) . '</label></th><td><fieldset>';
printf( '<legend class="screen-reader-text"><span>%s</span></legend>', esc_html__( '2FA Mode', 'quick-2fa' ) );

printf(
	'<label><input type="radio" name="%s" value="%s" %s><strong>%s</strong><p class="description">%s</p></label><br>',
	esc_attr( $const_option_mode ),
	esc_attr( $const_mode_disabled ),
	checked( $mode, $const_mode_disabled, false ),
	esc_html_x( 'Disabled', '2FA mode option label', 'quick-2fa' ),
	esc_html__( 'Two-factor authentication is disabled. Not recommended for production sites.', 'quick-2fa' )
);

printf(
	'<label><input type="radio" name="%s" value="%s" %s><strong>%s</strong><p class="description">%s</p></label><br>',
	esc_attr( $const_option_mode ),
	esc_attr( $const_mode_all ),
	checked( $mode, $const_mode_all, false ),
	esc_html__( 'Enabled for all users', 'quick-2fa' ),
	esc_html__( 'All users, including subscribers, will be required to verify their identity.', 'quick-2fa' )
);

printf(
	'<label><input type="radio" name="%s" value="%s" %s><strong>%s</strong><p class="description">%s</p></label>',
	esc_attr( $const_option_mode ),
	esc_attr( $const_mode_roles ),
	checked( $mode, $const_mode_roles, false ),
	esc_html__( 'Enabled for specific roles', 'quick-2fa' ),
	esc_html__( 'Only users with selected roles will be required to verify their identity.', 'quick-2fa' )
);

echo '</fieldset></td></tr>';

printf(
	'<tr id="protected-roles-row" class="%s"><th scope="row"><label for="quick2fa_protected_roles">%s</label></th><td>',
	$const_mode_roles !== $mode ? 'hidden' : '',
	esc_html__( 'Protected Roles', 'quick-2fa' )
);

printf(
	'<select name="%s[]" id="quick2fa_protected_roles" multiple="multiple" class="regular-text">',
	esc_attr( $const_option_protected_roles )
);

foreach ( $all_roles as $quick_2fa_role_slug => $quick_2fa_role_name ) {
	printf(
		'<option value="%s" %s>%s</option>',
		esc_attr( $quick_2fa_role_slug ),
		in_array( $quick_2fa_role_slug, $protected_roles, true ) ? 'selected' : '',
		esc_html( $quick_2fa_role_name )
	);
}

printf(
	'</select><p class="description">%s</p></td></tr>',
	esc_html__( 'Select which user roles require two-factor authentication.', 'quick-2fa' )
);

printf(
	'<tr><th scope="row"><label for="quick2fa_verification_period">%s</label></th><td><input type="number" name="%s" id="quick2fa_verification_period" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Verification Period', 'quick-2fa' ),
	esc_attr( $const_option_verification_period ),
	esc_attr( $verification_period ),
	(int) $field_bounds['verification_period']['min'],
	(int) $field_bounds['verification_period']['max'],
	esc_html_x( 'days', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest period in days */
			__( 'How long a verification trusts the device when "Trust this device" is left unticked (%1$d-%2$d days). Not used when trusted devices are disabled.', 'quick-2fa' ),
			$field_bounds['verification_period']['min'],
			$field_bounds['verification_period']['max']
		)
	)
);

printf(
	'<tr><th scope="row"><label for="quick2fa_code_length">%s</label></th><td><input type="number" name="%s" id="quick2fa_code_length" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Code Length', 'quick-2fa' ),
	esc_attr( $const_option_code_length ),
	esc_attr( $code_length ),
	(int) $field_bounds['code_length']['min'],
	(int) $field_bounds['code_length']['max'],
	esc_html_x( 'digits', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest code length in digits */
			__( 'Length of the verification code (%1$d-%2$d digits).', 'quick-2fa' ),
			$field_bounds['code_length']['min'],
			$field_bounds['code_length']['max']
		)
	)
);

printf(
	'<tr><th scope="row"><label for="quick2fa_code_expiry">%s</label></th><td><input type="number" name="%s" id="quick2fa_code_expiry" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Code Expiry', 'quick-2fa' ),
	esc_attr( $const_option_code_expiry ),
	esc_attr( $code_expiry ),
	(int) $field_bounds['code_expiry']['min'],
	(int) $field_bounds['code_expiry']['max'],
	esc_html_x( 'minutes', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest expiry in minutes */
			__( 'How long verification codes remain valid (%1$d-%2$d minutes).', 'quick-2fa' ),
			$field_bounds['code_expiry']['min'],
			$field_bounds['code_expiry']['max']
		)
	)
);

printf(
	'<tr><th scope="row"><label for="quick2fa_trusted_device_expiry">%s</label></th><td><input type="number" name="%s" id="quick2fa_trusted_device_expiry" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Trust Device Duration', 'quick-2fa' ),
	esc_attr( $const_option_trusted_device_expiry ),
	esc_attr( $trusted_device_expiry ),
	(int) $field_bounds['trusted_device_expiry']['min'],
	(int) $field_bounds['trusted_device_expiry']['max'],
	esc_html_x( 'days', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest duration in days */
			__( 'How long a trusted device remains trusted before requiring 2FA again (%1$d-%2$d days).', 'quick-2fa' ),
			$field_bounds['trusted_device_expiry']['min'],
			$field_bounds['trusted_device_expiry']['max']
		)
	)
);

printf(
	'<tr><th scope="row"><label for="quick2fa_lockout_duration">%s</label></th><td><input type="number" name="%s" id="quick2fa_lockout_duration" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Auto-Lock Duration', 'quick-2fa' ),
	esc_attr( $const_option_lockout_duration ),
	esc_attr( $lockout_duration ),
	(int) $field_bounds['lockout_duration']['min'],
	(int) $field_bounds['lockout_duration']['max'],
	esc_html_x( 'minutes', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest duration in minutes */
			__( 'Duration to lock accounts after too many failed verification attempts (%1$d-%2$d minutes).', 'quick-2fa' ),
			$field_bounds['lockout_duration']['min'],
			$field_bounds['lockout_duration']['max']
		)
	)
);

echo '</tbody></table>';

// Email Settings Section.
printf( '<h2>%s</h2>', esc_html__( 'Email Settings', 'quick-2fa' ) );
echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="quick2fa_email_from_name">%s</label></th><td><input type="text" name="%s" id="quick2fa_email_from_name" value="%s" class="widefat"><p class="description">%s</p></td></tr>',
	esc_html__( 'From Name', 'quick-2fa' ),
	esc_attr( $const_option_email_from_name ),
	esc_attr( $email_from_name ),
	esc_html__( 'The name that appears in the "From" field of verification emails.', 'quick-2fa' )
);

printf(
	'<tr><th scope="row"><label for="quick2fa_email_from_address">%s</label></th><td><input type="email" name="%s" id="quick2fa_email_from_address" value="%s" class="widefat"><p class="description">%s</p></td></tr>',
	esc_html__( 'From Address', 'quick-2fa' ),
	esc_attr( $const_option_email_from_address ),
	esc_attr( $email_from_address ),
	esc_html__( 'The email address that appears in the "From" field of verification emails.', 'quick-2fa' )
);

printf(
	'<tr><th scope="row"><label for="quick2fa_email_subject">%s</label></th><td><input type="text" name="%s" id="quick2fa_email_subject" value="%s" class="widefat"><p class="description">%s</p></td></tr>',
	esc_html__( 'Email Subject', 'quick-2fa' ),
	esc_attr( $const_option_email_subject ),
	esc_attr( $email_subject ),
	esc_html__( 'Subject line for verification emails.', 'quick-2fa' )
);

echo '</tbody></table>';

// Password Reminder Settings Section.
printf( '<h2>%s</h2>', esc_html__( 'Password Reminder Settings', 'quick-2fa' ) );
echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="quick2fa_password_reminders_enabled">%s</label></th><td><label><input type="checkbox" name="%s" id="quick2fa_password_reminders_enabled" value="1" %s> %s</label><p class="description">%s</p></td></tr>',
	esc_html__( 'Password Reminders', 'quick-2fa' ),
	esc_attr( $const_option_password_reminders_enabled ),
	checked( $password_reminders_enabled, 1, false ),
	esc_html__( 'Enable password change reminders', 'quick-2fa' ),
	esc_html__( 'Periodically remind users to update their passwords.', 'quick-2fa' )
);

printf(
	'<tr><th scope="row"><label for="quick2fa_password_reminder_period">%s</label></th><td><input type="number" name="%s" id="quick2fa_password_reminder_period" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Reminder Period', 'quick-2fa' ),
	esc_attr( $const_option_password_reminder_period ),
	esc_attr( $password_reminder_period ),
	(int) $field_bounds['password_reminder_period']['min'],
	(int) $field_bounds['password_reminder_period']['max'],
	esc_html_x( 'days', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest period in days */
			__( 'Remind users to change their password after this many days (%1$d-%2$d days).', 'quick-2fa' ),
			$field_bounds['password_reminder_period']['min'],
			$field_bounds['password_reminder_period']['max']
		)
	)
);

printf(
	'<tr><th scope="row"><label for="quick2fa_password_reminder_cooldown">%s</label></th><td><input type="number" name="%s" id="quick2fa_password_reminder_cooldown" value="%s" min="%d" max="%d" class="small-text"> %s<p class="description">%s</p></td></tr>',
	esc_html__( 'Reminder Cooldown', 'quick-2fa' ),
	esc_attr( $const_option_password_reminder_cooldown ),
	esc_attr( $password_reminder_cooldown ),
	(int) $field_bounds['password_reminder_cooldown']['min'],
	(int) $field_bounds['password_reminder_cooldown']['max'],
	esc_html_x( 'days', 'unit suffix after a number input', 'quick-2fa' ),
	esc_html(
		sprintf(
			/* translators: %1$d and %2$d are the shortest and longest cooldown in days */
			__( 'Wait this many days before showing the reminder again if dismissed (%1$d-%2$d days).', 'quick-2fa' ),
			$field_bounds['password_reminder_cooldown']['min'],
			$field_bounds['password_reminder_cooldown']['max']
		)
	)
);

echo '</tbody></table>';

// AI Agents Section.
printf( '<h2>%s</h2>', esc_html_x( 'AI Agents', 'settings section heading; AI software assistants', 'quick-2fa' ) );
echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="quick2fa_abilities_enabled">%s</label></th><td><label><input type="checkbox" name="%s" id="quick2fa_abilities_enabled" value="1" %s> %s</label><p class="description">%s</p>%s</td></tr>',
	esc_html_x( 'Abilities API', 'settings field label; the WordPress Abilities API feature', 'quick-2fa' ),
	esc_attr( $const_option_abilities_enabled ),
	checked( $abilities_enabled, true, false ),
	esc_html__( 'Let AI agents query account security', 'quick-2fa' ),
	esc_html__( 'Lets an administrator\'s AI agent ask when users last changed their password, logged in or verified, whether accounts are locked, and for recent security events. Read-only: an agent can never lock, unlock or change anything through Quick 2FA. IP addresses and email addresses are never returned.', 'quick-2fa' ),
	$is_abilities_api_available ? '' : sprintf( '<p class="description">%s</p>', esc_html__( 'Needs WordPress 6.9 or later; this site\'s WordPress has no Abilities API.', 'quick-2fa' ) )
);

echo '</tbody></table>';

// Uninstall Section.
printf( '<h2>%s</h2>', esc_html_x( 'Uninstall', 'settings section heading', 'quick-2fa' ) );
echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="quick2fa_delete_data_on_uninstall">%s</label></th><td><label><input type="checkbox" name="%s" id="quick2fa_delete_data_on_uninstall" value="1" %s> %s</label><p class="description">%s</p></td></tr>',
	esc_html__( 'Plugin Data', 'quick-2fa' ),
	esc_attr( $const_option_delete_data_on_uninstall ),
	checked( $delete_data_on_uninstall, true, false ),
	esc_html__( 'Delete all plugin data when uninstalled', 'quick-2fa' ),
	esc_html__( 'When the plugin is deleted from the Plugins screen, also delete its settings, account locks, trusted devices, event logs and last-login records. Deactivating the plugin never deletes settings or user data.', 'quick-2fa' )
);

echo '</tbody></table>';

submit_button();

echo '</form></div>';
