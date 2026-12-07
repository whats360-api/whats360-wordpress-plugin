# Release history

The release record for Whats360 Notifications for WordPress (plugin name: Notivane Order Alerts). Newest first. This record is never rewritten: a new version is added at the top, and an older entry is corrected only when a fact in it was wrong, with the correction stated in the entry.

From this point on, this file together with [CHANGELOG.md](CHANGELOG.md) and the GitHub Releases is the official release record for the plugin. The WordPress.org listing and the publishing record are sources, not the record of last resort.

| Version | Release date | Update type | Status | Release files |
|---|---|---|---|---|
| 1.2.0 | In test, not yet published | Minor: new AI tab and AI writer | Not submitted to WordPress.org | Not attached: awaiting release approval |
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
