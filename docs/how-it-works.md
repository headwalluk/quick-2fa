# How Quick 2FA works

## Design philosophy

Quick 2FA is built around four principles:

1. **Minimal attack surface** — uses WordPress's existing `wp-login.php` endpoint rather than introducing custom URLs or rewrite rules
2. **Early interception** — checks happen on `admin_init` at priority 1, before any admin code loads
3. **No theme/plugin interference** — 2FA pages render in the WordPress login context, where themes don't load and most plugins are dormant
4. **Fail secure** — if anything goes wrong, deny access rather than allow

## Request flow

When a logged-in user accesses any admin page:

```
admin_init (priority 1)
  └── Plugin::check_verification()
        ├── should_skip_check()?
        │     ├── WP-CLI request? → skip
        │     ├── AJAX request? → skip
        │     ├── REST API request? → skip
        │     ├── cron job? → skip
        │     ├── XML-RPC request? → skip
        │     ├── Application Password auth? → skip
        │     ├── User Switching active? → skip
        │     └── theme/plugin editor loopback? → skip
        │
        ├── Account locked? → wp_logout() + wp_die()
        │
        ├── Plugin in disabled mode? → stop here
        │
        ├── Verification needed?
        │     └── Yes → store return URL → redirect to ?q2fa=verify
        │
        └── Password reminder needed?
              └── Yes → redirect to ?q2fa=password
```

When the user lands on `wp-login.php?q2fa=verify`:

1. `login_init` fires → `Plugin::handle_login_actions()` refuses a locked account, sends the user to the admin area if the mode is Disabled, and otherwise renders the verification template
2. If the user has no valid code yet, one is generated with `random_int()`, hashed with `wp_hash_password()` and stored in user meta. A reload reuses the existing code instead of sending another
3. The plain code is emailed to the user via `wp_mail()`
4. User submits the code → `Verification_Code_Handler::verify()` checks against the stored hash
5. On success → the current login session is marked as verified → if trusted devices are enabled, the device-trust cookie is set (see [trusted devices](trusted-devices.md)) → the return URL is read from its transient → redirect
6. On the next admin page load, the password reminder check runs, and may redirect to `wp-login.php?q2fa=password`. That page makes the same checks first: a locked account is refused, a Disabled mode sends the user to the admin area, a session that hasn't verified is sent to the code page, and a user with no reminder due is sent back

## What gets protected

By default (**Enabled for all users**), every user who reaches the admin area must verify, including subscribers, who can open their profile page. **Enabled for specific roles** limits this to the protected roles, which default to any role with the `install_plugins` or `manage_options` capability. See [configuration](configuration.md#2fa-mode).

The check runs when an admin page loads, so a login that never visits `wp-admin` is not challenged. A shop customer who logs in and stays on the front end, for example, never sees the verification page.

## What bypasses 2FA

The following requests skip the 2FA check entirely. **This is intentional and important** — without these bypasses, the plugin would break automation, integrations, and recovery paths.

| Bypass | Why |
|--------|-----|
| WP-CLI | Server-side automation, can't email a code to a script |
| AJAX (`wp_doing_ajax()`) | Admin screens and plugins call `admin-ajax.php` in the background, where a redirect to the verification page would break them |
| REST API (`REST_REQUEST`) | The block editor and integrations call the REST API in the background, for the same reason |
| Cron (`wp_doing_cron()`) | Scheduled background tasks, no human present |
| XML-RPC (`XMLRPC_REQUEST`) | Legacy integration endpoint, app-level auth |
| Application Passwords | Already represents an explicit out-of-band credential decision |
| User Switching plugin | Admin-initiated impersonation, already authenticated as admin |
| Theme/plugin editor loopback | After a PHP edit, core requests an admin URL to check the site still loads, and reverts the edit if that request is redirected. Validated against core's `scrape_key_*` transient so bare query params don't bypass |
| Plugin mode set to `disabled` | The master off switch — useful as a temporary recovery state (see [configuration](configuration.md#2fa-mode)). Turns off verification and the password reminder, but not account locks |

**AJAX and REST requests are not challenged even from a session that hasn't verified.** Quick 2FA guards the admin screens, not every authenticated request: a user who has the password but not the code can't open the admin area, but a request they send directly to `admin-ajax.php` or the REST API with their login cookie is not stopped. An automatic lock logs out the account's open sessions at their next admin page load (a manual lock ends them straight away), but not on those routes; to end them straight away, run `wp user session destroy <user> --all`. Quick 2FA's own [abilities](ai-agents.md) are the exception: called from a browser login, they refuse a session that hasn't verified.

If you need to *also* protect any of these endpoints, that's a different security control (Application Passwords with strong scope, IP allow-listing at the web server, etc.) — Quick 2FA deliberately stays out of those layers.

## Last-login recording

Since v1.3.0 Quick 2FA records **when each user last logged in**, for every user, on every
successful login — not just the logins it challenges. WordPress core keeps no such record.

This is the one thing the plugin does outside the 2FA flow. It is passive: a `wp_login`
listener and a single user-meta write. It does not change who is challenged, does not read or
write any 2FA state, and has no setting. Nothing in Quick 2FA consumes the data — it is
recorded for site owners and integrations that need to answer "who has gone dormant?".

The same bypasses listed above apply, for the same underlying reason: Application Password and
REST authentication do not fire `wp_login`, so they leave no timestamp. A missing timestamp
therefore means *unknown*, not *never logged in*. Developers consuming this data should read
[reading last-login data](developers/extending.md#reading-last-login-data) first, and site
owners who don't want it recorded can disable it with the `quick2fa_record_last_login`
[filter](developers/hooks-and-filters.md#quick2fa_record_last_login).

## Where data lives

| Data | Storage |
|------|---------|
| Per-user state (code hash, lock status, trusted devices, event log) | `wp_usermeta`, keys starting `_quick2fa_` |
| When the password was last changed, for reminders (`_password_last_changed`) | `wp_usermeta`. The one key without the plugin prefix |
| Last-login timestamp (`_quick2fa_last_login`) | `wp_usermeta` |
| Date this site started recording logins (`quick2fa_last_login_since`) | `wp_options` (autoloaded) |
| Plugin settings | `wp_options` (autoloaded), names starting `quick2fa_` |
| Which login sessions have verified | WordPress's own session data (`session_tokens` user meta), removed when the session ends |
| Device-trust token | A cookie in the user's browser; only its SHA-256 hash is stored server-side |
| Return URLs after verification | Transients (`q2fa_return_{user_id}`, 5-minute TTL) |
| Code-sending rate limit | Transients (`q2fa_rate_limit_code_gen_{user_id}`, 15-minute TTL) |

Codes are **never stored in plaintext** — they're hashed with `wp_hash_password()` and verified with `wp_check_password()`, the same primitives WordPress uses for user passwords.

## Privacy

Everything Quick 2FA stores stays on your site, in the places listed above. Of it, these are personal data:

- **Last-login timestamps**, recorded for every user on every successful login. Turn recording off with the `quick2fa_record_last_login` [filter](developers/hooks-and-filters.md#quick2fa_record_last_login)
- **The security event log**, which records the time, IP address and user agent of each event, the email address each code was sent to, and the user ID of an administrator who locked, unlocked or revoked devices, kept to the 50 most recent entries per user. See [account locking](account-locking.md)
- **Verification and password-change timestamps**

Verification codes and trusted-device tokens are stored only as hashes. The raw device token lives only in a secure cookie in the user's browser.

The plugin sends nothing about your site or its users to an external service. Its only outbound requests are the GitHub updater's. At most every 12 hours it checks `api.github.com/repos/headwalluk/quick-2fa/releases/latest`, and reads the released `quick-2fa.php` header from `raw.githubusercontent.com` for its PHP and WordPress requirements. When someone opens **View details**, it also reads `CHANGELOG.md` from `api.github.com`, and keeps it for 12 hours. All of them send a plain `WordPress` user agent, not WordPress's default, which names the site's URL; GitHub sees only the server's IP address. When an update is installed, WordPress itself downloads the zip from `github.com` with that default user agent, so that one request does include the site's URL. Turn the updater off with the `quick2fa_updater_enabled` [filter](developers/hooks-and-filters.md).

## Deactivating and deleting the plugin

Deactivating Quick 2FA never deletes settings or user data, so reactivating it picks up where it left off. It only clears short-lived entries: return URLs, the code-sending limit and pending Users-screen notices.

Deleting the plugin from the Plugins screen also keeps everything, unless **Delete all plugin data when uninstalled** is ticked under **Settings → Quick 2FA → Uninstall**. With it ticked, deleting the plugin removes its settings, account locks, trusted devices, event logs, last-login records, outstanding codes and the `_password_last_changed` key. That key has no plugin prefix, so if another plugin also uses it, its values go too. Left unticked, the default, a reinstall finds the site as it was, locked accounts included.

Last-login records can't be recreated once they're gone (see [reading last-login data](developers/extending.md#retention)), so export them first if you might want them later.

On a site with a persistent object cache, a few short-lived entries (return URLs, the code-sending limit and Users-screen notices) stay in the cache after deletion and expire within 15 minutes.

## See also

- [Configuration](configuration.md) — Tuning the behaviour
- [Trusted devices](trusted-devices.md) — How device trust changes the request flow
- [Account locking](account-locking.md) — What happens after too many failed attempts
