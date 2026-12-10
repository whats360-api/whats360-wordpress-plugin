# Release history

The release record for Whats360 Notifications for WordPress (plugin name: Notivane Order Alerts). Newest first. This record is never rewritten: a new version is added at the top, and an older entry is corrected only when a fact in it was wrong, with the correction stated in the entry.

From this point on, this file together with [CHANGELOG.md](CHANGELOG.md) and the GitHub Releases is the official release record for the plugin. The WordPress.org listing and the publishing record are sources, not the record of last resort.

| Version | Release date | Update type | Status | Release files |
|---|---|---|---|---|
| 1.2.0 | In test, not yet published | Minor: new AI tab and AI writer | Not submitted to WordPress.org | Not attached: awaiting release approval |
| 1.1.10 | December 10, 2026 | Patch: filled-length guard, amount parsing, retry description | Uploaded to WordPress.org on December 10, 2026, as an update to the existing submission; directory review pending | GitHub Release v1.1.10 |
| 1.1.9 | Not published | Patch: delivery, money and log work, listed in the plugin readme | Not released; replaced by 1.1.10 | Not archived |
| 1.1.8 | Not published | Patch: queued-send payload, admin-created orders | Not released; replaced by 1.1.9 | Not archived |
| 1.1.7 | December 7, 2026 | Patch: delivery, duplicate guard, FluentCart and SureCart events | Uploaded to WordPress.org, under review | GitHub Release v1.1.7 |
| 1.1.5 | December 6, 2026 | Patch: Terms of Use tab | Uploaded to WordPress.org, superseded | Not archived |
| 1.0.0 | December 6, 2026 | First release | Uploaded to WordPress.org, superseded | Not archived |

## 1.2.0 - in test, not yet published

- Version number: 1.2.0
- Update type: minor. New features, no breaking change to settings or data.
- New: AI tab, the AI writer button in Campaigns and Templates, the Gemini key and model list.
- Compatibility: WordPress 6.0+, PHP 7.4+. Unchanged from 1.1.7.
- Upgrade requirement: none. The settings option and the log table are read as they are.
- Distribution: not submitted. The build has been installed and exercised on a test site.
- Public release files: none attached until the release is approved.

## 1.1.10 - December 10, 2026

- Version number: 1.1.10
- Update type: patch. Fixes only; no change to the saved settings or the log table.
- Fixed: a finished message is measured after its variables are filled and refused when it is too long, with one line in the Log; an amount with more than one dot and no thousands group is written as it arrived instead of losing every dot but the last.
- Changed: the retry setting's description says what actually happens; the campaign and template help state that the service fills `{{name}}` and `{{phone}}` per recipient.
- Compatibility: WordPress 6.0+, PHP 7.4+, tested up to WordPress 7.2.
- Upgrade requirement: none. The settings option and the log table are read as they are.
- Distribution: uploaded to WordPress.org on December 10, 2026, as an update to the existing submission; directory review pending.
- Public release file: the ZIP uploaded to WordPress.org, 183,752 bytes, attached to the GitHub Release v1.1.10.

## 1.1.9 - not published

- Version number: 1.1.9
- Update type: patch. Fixes only.
- Not released: 1.1.9 was built and replaced by 1.1.10 before it was submitted. Its full change list is in the plugin readme, `src/readme.txt`.
- Compatibility: WordPress 6.0+, PHP 7.4+.
- Upgrade requirement: none.
- Public release file: none.

## 1.1.8 - not published

- Version number: 1.1.8
- Update type: patch. Fixes only.
- Not released: replaced by 1.1.9 and then 1.1.10. Its change list is in the plugin readme, `src/readme.txt`.
- Compatibility: WordPress 6.0+, PHP 7.4+.
- Upgrade requirement: none.
- Public release file: none.

## 1.1.7 - December 7, 2026

- Version number: 1.1.7
- Update type: patch. Fixes only.
- Fixed: post, comment and new-user events are sent again and deduplicated on their object; the duplicate guard is atomic under simultaneous requests; the FluentCart shipped event and the SureCart paid event use the right hooks; template placeholders with empty values are removed before sending.
- Compatibility: WordPress 6.0+, PHP 7.4+.
- Upgrade requirement: none.
- Distribution: uploaded to WordPress.org on December 7, 2026, and under review by the plugins team.
- Public release file: the ZIP published on WordPress.org, attached to the GitHub Release v1.1.7.

## 1.1.5 - December 6, 2026

- Version number: 1.1.5
- Update type: patch.
- Added: Terms of Use tab with a required acceptance before anything is sent.
- Distribution: uploaded to WordPress.org on December 6, 2026, later superseded by 1.1.7.

## 1.0.0 - December 6, 2026

- Version number: 1.0.0
- Update type: first release.
- Distribution: first upload to WordPress.org, December 6, 2026, later superseded.

## Versions without a recorded date

1.1.1, 1.1.2, 1.1.3, 1.1.4 and 1.1.6 exist in the plugin's own readme and are described in [CHANGELOG.md](CHANGELOG.md), but the publishing record does not carry a date for them. They are listed here without a date rather than with an invented one.

## How a new version is added

The steps are written down in [docs/release-process.md](docs/release-process.md) and bind future work on this repository.
