# Updates

## How a site gets a new version

Through WordPress.org, and only through WordPress.org.

The plugin ships no update mechanism of its own. There is no `update_plugins` filter, no `pre_set_site_transient_update_plugins` hook, no bundled updater and no self-hosted update endpoint in the 1.1.10 build. A site sees a new version when WordPress.org serves one for the slug `notivane-order-alerts`, and not before.

## Where 1.1.10 stands

- `readme.txt` carries `Stable tag: 1.1.10`; the plugin header carries `Version: 1.1.10`; `W360N_VERSION` is `1.1.10`.
- 1.1.10 was uploaded to WordPress.org on December 10, 2026 and is under review there.
- While a plugin is in review, WordPress.org has no source repository for it and no update to serve: `https://plugins.svn.wordpress.org/notivane-order-alerts/` answers 404 and the plugins API answers "Plugin not found".
- So the only installable file today is the release asset on this repository: [v1.1.10](../releases/README.md), `notivane-order-alerts-1.1.10.zip`.

## This repository's part

- The GitHub Release carries the file for a version that is cleared for public release, and nothing for a version that is not.
- [CHANGELOG.md](../CHANGELOG.md) and [RELEASE_HISTORY.md](../RELEASE_HISTORY.md) are the history of what shipped and when.
- [release-process.md](release-process.md) is the protocol every future release follows.
- The version in the plugin header, the `Stable tag` in `readme.txt`, the changelog entry and the tag carry the same number.

## Never

- No self-hosted update server, and no second source of updates beside WordPress.org.
- No version number change without a build behind it.
- Never move or re-create a tag, and never replace a file already published on a release.
