# Release and update process

This process binds every future release of the WordPress plugin. It exists so that this repository stays the official public record of the plugin: what each version is, when it shipped, what changed, and what it needs.

From this point on, the publishing and update records live on GitHub as well. `CHANGELOG.md`, `RELEASE_HISTORY.md` and the GitHub Releases in this repository are the official record going forward, kept current with every release; the WordPress.org listing and the publishing record are sources, not the record of last resort.

## When a new version ships

1. **Detect the new version.** A new build is announced by the build side. Do not start from a version number alone; wait for the build and its record.
2. **Review its publishing record.** Read the record for that version: number, date, what was uploaded, what was tested, what was found and fixed.
3. **Extract public changes only.** Take what a customer may see: features, fixes, compatibility, upgrade requirements. Leave out internal notes, credentials, account details, internal links and anything not cleared for publication.
4. **Update `CHANGELOG.md`.** Add a new entry at the top. Never rewrite an old entry to hide a later change; correct a fact only when it was wrong, and say so.
5. **Update `RELEASE_HISTORY.md`.** Add a row: version, release date, update type, status, release files. Newest first.
6. **Update `README.md`** when public information changed: requirements, tab list, version table.
7. **Update the user guides** (`USER_GUIDE.md`, `SETTINGS.md`, `docs/ui-reference.md`) when the UI or a feature changed. A tab or a setting that does not exist in the shipped build is never documented.
8. **Update `COMPATIBILITY.md`** from the tests actually run, and mark anything untested as Needs Verification rather than assumed.
9. **Create a new GitHub Release**, tagged `v<version>`, with the release notes taken from the changelog entry.
10. **Attach the approved release file.** Attach the ZIP only when that version is cleared for public release. A build that is not yet published stays documented without a binary.
11. **Review the documentation after publishing.** Open the published repository and read the changed files as a customer would.
12. **Confirm there is no conflict** between the documentation and the actual version: version numbers, tab names, setting names, defaults, dates.

## What does not trigger an update

Code changing is not a release. Distinguish an internal edit from a user-facing change. If a build changes nothing a customer sees, it gets no changelog entry, no release and no new version number.

## Never

- Never invent a version, a date, a feature or a test result.
- Never edit an old release to look better. Add a new one.
- Never attach a file that is not cleared for public release.
- Never publish a token, a key, a password, customer data or an internal link.
- Never force-push or rewrite this repository's history; the record is append-only.

## Git tags and versioning

- Semantic Versioning: MAJOR.MINOR.PATCH. A MAJOR change breaks settings or data; a MINOR adds features without breaking; a PATCH fixes.
- Every official version gets a tag `v<version>`, for example `v1.1.7`, and a GitHub Release with that tag.
- The version in the plugin header, the version in the readme's `Stable tag`, the changelog entry and the tag all carry the same number.
