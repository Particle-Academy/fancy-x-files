# Changelog

Notable changes to `particle-academy/fancy-x-files`.

**BREAKING** marks anything that can stop working on upgrade. This package is
pre-1.0, so breaking changes land in MINOR releases — read those entries before
upgrading.

> Entries below **1.0** were reconstructed from git history when this file was
> introduced, so they summarise commit subjects rather than consumer impact.
> Everything from the next release onward is written by hand, in the same commit
> as the change.

---

## [Unreleased]

## [0.4.1] - 2027-01-01

### Security

- Parsing an untrusted robots file could consume far more memory and time
  than its size suggested. Shared rules are now held once, with unchanged
  access decisions. **Consumer action:** upgrade if you read robots files
  supplied by others.


## [0.4.0] - 2026-12-21

### Security

- **A crafted robots.txt could make `RobotsPolicy` answer "allowed" for a path it
  disallows.** Rules are now matched without a regular expression, and no rule can
  make matching give up. Every other answer is unchanged.
  **What to do:** upgrade if you evaluate robots.txt files from other sites.
- **A value can no longer add lines of its own to a generated file.** In
  robots.txt, security.txt, llms.txt, humans.txt and ai.txt, each run of line
  breaks inside a single-line value is now written as one space. Before, a value
  from a user or a CMS could add its own `Allow:`, `Policy:` or link line. The
  llms.txt `details` and the ai.txt `intro` stay multi-line, and sitemap.xml was
  already escaped.
  **What to do:** upgrade if any value comes from outside your code. If you put
  line breaks in a value on purpose, move that text into `details` or `intro`.
- **BREAKING: `protect()` now drops every `Allow` that re-opens the path**, not
  only the exact same text. After `protect('/admin')`, `Allow: /admin*`,
  `/admin/`, `/admin$` and `/*admin` are dropped too. A narrower rule such as
  `Allow: /admin/public` is still written, because that is a decision you made.
  **What to do:** nothing, unless you relied on one of those wider rules. Then use
  `disallow('/admin')` instead of `protect('/admin')`.
- **BREAKING: `protect()` now also covers crawlers that no group names.** Without
  a `User-agent: *` group, any such crawler could fetch a protected path, and
  `protect()` with no group at all protected nothing. When no group names `*`, one
  that holds only the protected paths is now written last. Nothing else is blocked
  or opened, and `validate()` no longer reports a missing group when `protect()`
  wrote one.
  **What to do:** upgrade if you call `protect()` without a `*` group. If you
  compare the generated file with a saved copy, update the copy.

### Fixed

- A robots.txt with a numeric `User-agent` (`User-agent: 123`) threw a `TypeError`
  for every other crawler. It is now read like any other group.

### Changed

- Tests: `tests/fixtures/shared-cases.json` holds the matching, line-break and
  `protect()` cases that the PHP, Node and Python packages all run. Nothing to do.

## [0.3.0] - 2026-11-19

### Changed

- **BREAKING:** Laravel 13 is the minimum; an app on Laravel 12 or older can no
  longer install this; upgrade Laravel. On Laravel 13, or without Laravel at
  all, do nothing.
- composer.json now declares `conflict: laravel/framework <13.0, illuminate/support <13.0`;
  the core stays framework-free.
- Rebranded the display name to Fancy Dev Kit (README and package description). Package names, the npm scope, URLs and the `fancy-ui` MCP id are unchanged.
- **Docs:** `AGENTS.md` added: the guide to using this package (install, its entries on the Fancy MCP catalog server, API essentials, traps). `CONTRIBUTING.md` added for the contributor notes, with `CLAUDE.md` as a symlink to it. The README points to the MCP server and to `AGENTS.md`. No code changed; nothing to do.
- CI: re-pin org third-party allowlist to 2614224
- Tests: the Feature suite boots a first-party Laravel kernel (`tests/TestCase.php`) instead of `orchestra/testbench`, which is removed from `require-dev`; Pest moves to `^5.0`. `laravel/framework` is now a direct test dependency (the framework the optional adapter integrates with). The command tests assert `Artisan::call()`'s exit code rather than mocked console output. Same 37 tests, same 122 assertions. No runtime change; nothing to do.

## 0.2.0 — 2026-08-07

### Fixed

- **The package could not publish to Packagist at all.** `composer.json` carried
  two long-standing errors that `composer validate` flags as publish errors:

  - a hardcoded `"version": "0.1.1"`. Packagist uses that field in preference to
    the git tag, so every release published as whatever the field said rather
    than what was tagged — which is why the registry listed `0.1.1` / `0.1.0`
    while the repo's tags were `v0.1.1` / `v0.1.0`, and why tagging a new
    version changed nothing.
  - a stray top-level `"repository"` key. The schema defines `repositories`
    (plural, an array); an unknown top-level property is rejected outright.

  Both are removed. The version now comes from the tag, which is what every
  other package in the kit already does.

  **What you must do:** nothing. This only affects whether releases reach the
  registry.

### Changed

- **BREAKING — PHP 8.2 is no longer supported.** `require.php` moves from `^8.2` to `^8.4`.

  **What you must do:** on PHP 8.4 or newer, nothing. On 8.2, either upgrade PHP first or stay on the previous release — it keeps working and is unaffected by this.

- CI now tests PHP 8.4 only, instead of a matrix spanning versions this package no longer claims to support. A matrix that tests what the manifest forbids is worse than none — it reports green for a combination nobody can install.

### Why

These are the kit 0.5 platform floors. The suite was split across PHP 8.2 and 8.3 with the framework spanning 11–13, so no package could rely on anything newer than its weakest sibling. Every PHP package in the kit takes the same floors at once, so a consumer never has to resolve a mix.

Pre-1.0, so this lands in a MINOR. **No API changed, nothing was removed, nothing was renamed** — only what the package requires.


## 0.1.1 — 2026-06-17

### Fixed

- **laravel:** make well-known routes cacheable for route:cache deploy

## 0.1.0 — 2026-06-17

### Added

- fancy-x-files PHP core + Laravel adapter (v0.1.0)
