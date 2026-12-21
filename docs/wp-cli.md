# WP-CLI reference

All commands are namespaced under `wp quick-2fa`. Run `wp help quick-2fa <command>` for the canonical built-in help on any command.

> The `<user>` argument accepts a numeric user ID, a login (e.g. `john_doe`), or an email address.

Every command that changes something takes `--dry-run` (from 1.9.0): it reports what the command would do, without asking for confirmation and without changing anything.

## User management

### `lock <user> [--dry-run]`

Lock a user account permanently and end all of its active sessions.

```bash
wp quick-2fa lock 123
wp quick-2fa lock john_doe
wp quick-2fa lock john@example.com
wp quick-2fa lock john_doe --dry-run    # report its lock status and session count
```

WP-CLI runs as no particular user, so nothing stops this locking your own account. The admin UI refuses to; the CLI does not.

### `unlock <user> [--dry-run]`

Unlock a user account and reset their failed-attempt counter.

```bash
wp quick-2fa unlock 123
```

### `lock-all [--exclude=<user>] [--yes] [--dry-run]`

Emergency lockdown — lock every user account at once. **Always use `--exclude` to keep yourself unlocked.** If any lock can't be saved, or any user's sessions can't all be ended, the command still processes every user, then lists the failed IDs and exits with an error, so a script can tell.

```bash
wp quick-2fa lock-all --exclude=admin
wp quick-2fa lock-all --exclude=admin --yes    # skip confirmation prompt
wp quick-2fa lock-all --exclude=admin --dry-run    # check the count and the exclusion first
```

### `unlock-all [--yes] [--dry-run]`

Unlock every currently-locked user and reset their failed-attempt counters. Asks for confirmation unless `--yes` is given. As with `lock-all`, a failure for any user ends in an error listing their IDs. If the database can't list the users, both commands stop with an error before changing anything, rather than report that there was no one to lock or unlock.

```bash
wp quick-2fa unlock-all
wp quick-2fa unlock-all --yes    # skip confirmation prompt
wp quick-2fa unlock-all --dry-run    # list the IDs it would unlock
```

### `status <user> [--format=table|json|yaml]`

Show a user's login, email, lock state, last verification time, failed attempt count and trusted device count (unexpired devices only).

```bash
wp quick-2fa status admin
wp quick-2fa status john_doe --format=json
```

### `list-locked [--format=table|csv|json|yaml]`

List every currently-locked user with their lock-until time, or `Permanent` for a manual lock.

```bash
wp quick-2fa list-locked
wp quick-2fa list-locked --format=csv > locked.csv
```

## Trusted devices

### `clear-devices <user> [--dry-run]`

Remove all trusted device tokens for a user, expired ones included. They'll need to verify on every device on their next login.

```bash
wp quick-2fa clear-devices admin
```

## Emergency

### `emergency-disable [--yes] [--dry-run]`

Set Quick 2FA to `disabled` mode, bypassing all 2FA checks. Use this only if you can't complete verification (codes aren't arriving, for example) and have no other recovery path. It doesn't remove account locks: a locked account still can't log in or use an open session, so unlock it with `wp quick-2fa unlock`.

```bash
wp quick-2fa emergency-disable          # asks for confirmation
wp quick-2fa emergency-disable --yes
```

The action is recorded to the PHP error log so it leaves a paper trail. If the mode can't be saved, the command says so and exits with an error. **Re-enable 2FA from the settings page as soon as you've recovered access.**

## Configuration via CLI

Every setting is a WordPress option, so `wp option get` and `wp option update` work on all of them. [Configuration](configuration.md) lists each option name.

`wp option update` doesn't go through the settings page's checks, so Quick 2FA checks every value again when it reads it. A value it can't use, such as a code expiry of `0` or an unknown mode, is ignored in favour of the setting's default, and an error naming the option is written to the PHP error log by every request that reads settings, until it's corrected. A blank email subject, from name or from address uses the default without logging anything.

One setting has no field on the settings page and can only be changed this way: `quick2fa_disable_trusted_devices`, which makes every login session verify. See [trusted devices → disabling the feature](trusted-devices.md#disabling-the-feature).

## Plugin updates

The in-plugin GitHub updater also runs under WP-CLI (from 1.5.0), so the standard plugin commands see and install new releases:

```bash
wp plugin list --name=quick-2fa --fields=name,version,update,update_version
wp plugin update quick-2fa
```

See [troubleshooting](troubleshooting.md#the-plugin-updater-isnt-picking-up-new-releases) if a release isn't showing up.

## Examples — common operational tasks

### Audit who's locked

```bash
wp quick-2fa list-locked --format=table
```

### Reset a single user after they fat-fingered codes too many times

```bash
wp quick-2fa unlock john_doe
wp quick-2fa status john_doe   # confirm
```

### Suspected credential leak — lock everyone except yourself

```bash
wp quick-2fa lock-all --exclude=your_login --dry-run    # confirm the exclusion is you
wp quick-2fa lock-all --exclude=your_login
```

### Force everyone to verify again (after a security incident)

Clearing trusted devices stops them skipping verification, but a session that has already verified carries on until it ends. To challenge everyone straight away, end their sessions too:

```bash
wp user list --field=ID | xargs -I {} wp quick-2fa clear-devices {}
wp user list --field=ID | xargs -I {} wp user session destroy {} --all
```

The second command logs out every user, including you.
