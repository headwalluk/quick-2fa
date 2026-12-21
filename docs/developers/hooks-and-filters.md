# Hooks and filters

This is the **public extension surface** of Quick 2FA: the filters and actions below, plus the [other public contracts](#other-public-contracts) at the end of this page, the [WP-CLI commands](../wp-cli.md) and the [abilities](abilities.md). Anything not listed in those should be considered internal — it may change without notice between releases. Functions in the `Quick_2FA` namespace are private.

## Compatibility

- A filter's name and arguments don't change within a major version. New arguments are only ever added at the end.
- A renamed filter keeps working under its old name until at least the next major version. The old name's result is passed on to the new one, and WordPress raises a deprecation notice when `WP_DEBUG` is on. Each filter's entry below lists any deprecated name.
- Any change that could break an integration is listed in `CHANGELOG.md`.

## Filters

### `quick2fa_verify_intro`

Filter the intro text shown above the code input on the verification page. Applied at render time on every verification page load.

**Parameters:**
- `string $intro` — Default intro text

**Returns:** `string` — Plain text or a tight subset of inline HTML (see below).

```php
add_filter( 'quick2fa_verify_intro', function( $intro ) {
    return 'For security reasons, please enter the verification code we just sent you.';
} );
```

#### Allowed HTML

The returned string is rendered through `wp_kses()` with a tight whitelist. Anything outside the whitelist is silently stripped. The allowed tags are:

| Tag | Allowed attributes |
|-----|---------------------|
| `<a>` | `href`, `rel`, `target`, `title` |
| `<b>` | — |
| `<br>` | — |
| `<em>` | — |
| `<i>` | — |
| `<span>` | `class` |
| `<strong>` | — |

Plain text is always safe. Use the formatting tags to highlight key parts of the intro:

```php
add_filter( 'quick2fa_verify_intro', function( $intro ) {
    return '<strong>Heads up:</strong> we\'ve sent a one-time code to your email. ' .
           'See our <a href="https://example.com/security" rel="noopener" target="_blank">security policy</a> ' .
           'if you weren\'t expecting this.';
} );
```

The intro text is not user-configurable from the settings page — this filter is the only way to customise it. Add the filter from your theme's `functions.php`, a custom mu-plugin, or a site-specific plugin.

---

### `quick2fa_password_intro`

Filter the intro text shown above the password update form on the password reminder page. Applied at render time on every password reminder page load.

**Parameters:**
- `string $intro` — Default intro text

**Returns:** `string` — Plain text or the same tight subset of inline HTML as `quick2fa_verify_intro` (see allowed-tag table above).

```php
add_filter( 'quick2fa_password_intro', function( $intro ) {
    return 'Your password is overdue for a refresh — <strong>let\'s update it now</strong>.';
} );
```

Like `quick2fa_verify_intro`, this is filter-only — there's no settings UI for the intro text — and the returned string is rendered through `wp_kses()` with the same whitelist.

---

### `quick2fa_password_parameters`

Filter the parameters used by the built-in strong-password generator on the password reminder page.

**Parameters:**
- `array $defaults` — An array with keys:
  - `length` (`int`) — Password length. Default: a random length from 12 to 20
  - `special_chars` (`bool`) — Include common special characters (`!@#$%^&*()`). Default `true`
  - `extra_special_chars` (`bool`) — Include rarer special characters (`` -_ []{}<>~`+=,.;:/?| ``), which some systems reject. Default `false`

**Returns:** `array` — Same structure.

```php
add_filter( 'quick2fa_password_parameters', function( $params ) {
    return array(
        'length'              => random_int( 16, 24 ),
        'special_chars'       => true,
        'extra_special_chars' => false,
    );
} );
```

Each value is checked before use. The result goes to `wp_generate_password()` as its three arguments, so other keys are ignored:

- `length` must be an `int`, and is clamped to 8–64
- `special_chars` and `extra_special_chars` must be `bool`
- A value of the wrong type falls back to its default, and a return that isn't a non-empty array falls back to all three defaults

---

### `quick2fa_updater_enabled`

Disable the in-plugin GitHub auto-updater. Useful for staging environments, local development, or when you want to pin a site to a specific version.

**Parameters:**
- `bool $enabled` — `true` by default

**Returns:** `bool` — Return `false` to disable update checks. An update already found is withdrawn at once, so it is neither listed nor auto-installed. The plugin's row on the Plugins screen also loses its **View details** and auto-update links.

```php
// Disable updates on staging
add_filter( 'quick2fa_updater_enabled', function( $enabled ) {
    if ( defined( 'WP_ENVIRONMENT_TYPE' ) && 'staging' === WP_ENVIRONMENT_TYPE ) {
        return false;
    }
    return $enabled;
} );

// Pin a production site to its current version
add_filter( 'quick2fa_updater_enabled', '__return_false' );
```

The result is read with PHP's `FILTER_VALIDATE_BOOLEAN`: only `true`, `1`, `'1'`, `'true'`, `'on'` and `'yes'` leave updates on. Anything else turns them off, including `'no'`, `'off'`, `'false'`, and `null` from a callback that forgets to return a value.

**Deprecated name:** before 1.5.0 this filter was `quick_2fa_updater_enabled`. The old name still works: its result is passed on to `quick2fa_updater_enabled`, and WordPress raises a deprecation notice when `WP_DEBUG` is on. Rename your `add_filter()` call.

---

### `quick2fa_record_last_login`

Control whether Quick 2FA records a last-login timestamp for a given user. Applied on every successful login, before anything is written.

**Parameters:**
- `bool $record` — `true` by default
- `WP_User $user` — the user who just logged in

**Returns:** `bool` — Return `false` to skip recording for this user. Read as a boolean the same way as `quick2fa_updater_enabled`.

```php
// Don't record logins for a service account
add_filter( 'quick2fa_record_last_login', function( $record, $user ) {
    if ( 'api-service' === $user->user_login ) {
        return false;
    }
    return $record;
}, 10, 2 );

// Opt the whole site out of last-login recording
add_filter( 'quick2fa_record_last_login', '__return_false' );
```

See [Reading last-login data](extending.md#reading-last-login-data) for the data this writes and how to consume it.

---

### `quick2fa_abilities_capability`

The capability a user needs to run Quick 2FA's [abilities](abilities.md). Applied on every ability call. Only matters when the *Abilities API* setting is on.

**Parameters:**
- `string $capability` — `'manage_options'` by default

**Returns:** `string` — A capability name. An empty or non-string value falls back to `manage_options`.

```php
// Only users who can manage other users' roles may query account security
add_filter( 'quick2fa_abilities_capability', function( $capability ) {
    return 'promote_users';
} );
```

A request from a logged-in browser must also have passed 2FA, whatever the capability. See [Abilities API → Permission](abilities.md#permission).

---

## Actions

Both lock actions pass a `$context` array saying who or what acted:

| Key | Present | Value |
|-----|---------|-------|
| `source` | Always | `verification` (too many wrong codes), `admin_ui` or `wp_cli` |
| `reason` | Always | `failed_attempts`, `manual_lock` or `emergency_lockdown` for a lock; `manual_unlock` or `bulk_unlock` for an unlock |
| `admin_id` | From the admin UI | ID of the user who clicked the row action |

The same context is written to the account's event log.

### `quick2fa_account_locked`

Fires after an account is locked, automatically or by hand, once the lock is saved. If the lock can't be saved, it doesn't fire, and the failure is written to the PHP error log.

A lock never shortens a longer one. If the account already has a lock that ends later, that lock is kept and the action fires with its end time, so locking an account that is already locked by hand fires the action again.

**Parameters:**
- `int $user_id` — The locked user
- `int $locked_until` — Unix timestamp the lock ends. A manual lock is set about 200 years ahead
- `array $context` — See above

```php
// Email the site admin whenever an account is locked
add_action( 'quick2fa_account_locked', function( $user_id, $locked_until, $context ) {
    $user = get_userdata( $user_id );

    if ( $user instanceof WP_User ) {
        wp_mail(
            get_option( 'admin_email' ),
            'Quick 2FA locked an account',
            sprintf( '%s was locked (%s).', $user->user_login, $context['reason'] ?? 'unknown reason' )
        );
    }
}, 10, 3 );
```

---

### `quick2fa_account_unlocked`

Fires after an account is unlocked by hand, from the admin UI or WP-CLI, once the lock is removed. It also fires when an unlock is requested for an account that wasn't locked. It doesn't fire when a timed lock simply runs out, or when the lock can't be removed.

**Parameters:**
- `int $user_id` — The unlocked user
- `array $context` — See above

## What about constants and namespaced functions?

Constants and namespaced functions in `Quick_2FA\*` are **private**. Don't reference them from your own code — they may be renamed, removed, or restructured at any release without warning.

If you find yourself wanting to call into the plugin, that's a sign we need a public hook for your use case. Open an issue with details and we'll consider exposing one.

## Stored data

Quick 2FA's options and user meta are internal. Their names and formats may change, so integrate through the filters and actions above rather than reading them.

The one exception is last-login data, which is published for reading because WordPress keeps no equivalent:

| Key | Where | Value |
|-----|-------|-------|
| `_quick2fa_last_login` | User meta | Unix timestamp of the user's most recent login. See [reading last-login data](extending.md#reading-last-login-data) before relying on it |
| `quick2fa_last_login_since` | Option | Unix timestamp of the first login this site recorded |

Read these with `get_user_meta()` and `get_option()`, using the literal strings; the PHP constants that hold them are private. Don't write to them.

## Other public contracts

These are stable in the same way as the hooks above:

| Contract | Values |
|----------|--------|
| Login page URLs | `wp-login.php?q2fa=verify` (the verification page) and `wp-login.php?q2fa=password` (the password reminder page) |
| Script and style handles | `quick-2fa-login`, `quick-2fa-password-page`, `quick-2fa-settings`, `quick-2fa-profile`, `quick-2fa-users`. Use them to dequeue or to add your own styles after them |

The verification and password pages are rendered in the login context, and fire WordPress's own `login_enqueue_scripts`, `login_head` and `login_footer` actions. Code hooked to those for `wp-login.php` also runs on Quick 2FA's pages.
