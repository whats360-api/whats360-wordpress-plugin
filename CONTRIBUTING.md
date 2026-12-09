# Contributing

This repository is the public record of the Notivane Order Alerts plugin: what it does, what each version is, when it shipped, and now its source.

## What is where

| | |
|---|---|
| [`src/`](src) | The plugin source for 1.1.7, exactly as the published build ships it |
| [`docs/source-structure.md`](docs/source-structure.md) | The tree, the classes, the path a message takes, and where the source came from |
| [`docs/hooks-and-events.md`](docs/hooks-and-events.md) | The public hooks, the event keys, the webhook routes and the duplicate guard |
| [`docs/api-integration.md`](docs/api-integration.md) | The API client: address, authentication, redaction, what leaves the site |
| [`docs/updates.md`](docs/updates.md) | How a site gets a new version |
| [`docs/package-files.md`](docs/package-files.md) | Every file in the installable ZIP |
| [`docs/release-process.md`](docs/release-process.md) | The protocol every release follows |

## Changing the code

The source in `src/` is a published build, not a working copy. Do not edit it to look better, to fix a typo or to add a feature: a change to the code means a new build, a new version number and a new release, in that order, following [docs/release-process.md](docs/release-process.md).

If the source tree is ever replaced by a newer published build, update the provenance block at the top of `docs/source-structure.md` in the same change: the file name, the byte size and the SHA-256 of the build it came from.

## Changing the documentation

- Write what the shipped build does. A tab, a field, an event or a setting that is not in the shipped build is never documented.
- Mark anything untested as Needs Verification. Never describe a test that was not run.
- Keep the existing structure and voice: short declarative lines, a table where a table is clearer, no marketing.
- When a version ships, the version number, the `Stable tag`, the changelog entry, the release history row and the tag all carry the same number.

## Never

- Never invent a version, a date, a feature, a test result or a source.
- Never commit a token, a key, a password, an internal link or anything from a real shop: no orders, no customer names, no numbers.
- Never force-push, rewrite or squash this repository's history. It is append-only: a mistake is corrected by a new commit that says what it corrects.
- Never attach a file to a release that is not cleared for public release, and never replace or delete a file already published there.
- Never move or re-create a tag.

## Proposing a change

Open an issue, or a pull request against `main`, that says what is wrong or missing and what the change is. Keep a commit to one subject and its message plain: what changed and why. A pull request that changes both the code and its documentation should say which version the code belongs to.
