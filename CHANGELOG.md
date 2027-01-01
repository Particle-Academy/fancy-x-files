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

## [0.1.2] - 2027-01-01

### Security

- Security patch for the supported kit 0.4 line: robots rule blocks are stored
  once instead of being copied for each agent name. This prevents a small input
  from multiplying parsing memory. Ordinary access decisions and public APIs are unchanged.
  **Consumer action:** upgrade within this line if your app reads robots text
  from other sites. Single-line builder values also stay on one line, and robots
  matching no longer relies on regular-expression backtracking. Numeric agent
  names remain usable. No configuration change is needed.
- `protect()` keeps this older line's existing exact-rule behavior; this patch
  does not include the current line's broader wildcard and canonical-path rules.
  Earlier claims of an absolute guarantee were too broad. **Consumer action:**
  use server authorization to protect private resources; robots rules are crawler
  guidance, not access control.


## 0.1.1 — 2026-06-17

### Fixed

- **laravel:** make well-known routes cacheable for route:cache deploy

## 0.1.0 — 2026-06-17

### Added

- fancy-x-files PHP core + Laravel adapter (v0.1.0)
