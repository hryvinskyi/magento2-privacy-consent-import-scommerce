# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-11-30

### Fixed
- Disabling the Scommerce GDPR module no longer loses the journal before it is imported: `setup:upgrade` dropped the table `scommerce_gdpr_consent` once no enabled module declared it. This package now declares the table, with the old module's columns, keys and indexes, so the journal stays while the package is enabled. Removing the package afterwards drops the old table unless the Scommerce module is still enabled.

## [1.0.0] - 2026-11-30

### Added
- The console command `privacy-consent:import:scommerce [--dry-run]`, which imports the journal of the Scommerce GDPR consent module into the privacy consent journal. It prints the counts for each source and for the run, and a dry run writes nothing.
- A source maps to a form: `Contact Us` to `contact`, `Newsletter` to `newsletter`, `Order` to `checkout` and `Registration` to `registration`. A row of any other source is reported and skipped. `Order` rows are imported marked unverified, because the old module wrote one for every order whether or not a box was shown.
- An imported row keeps its date and its customer, takes the default store view of its website, and keeps the client address as the store view's address mode allows.
- The import can be run again: a second run adds only the rows that were not imported yet. A missing old table is reported and nothing changes.
