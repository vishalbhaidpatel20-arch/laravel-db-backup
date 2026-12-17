# Changelog

All notable changes to this project are documented here. The project follows [Semantic Versioning](https://semver.org).

## [2.0.0] - 2026-12-17

### Changed

- **Breaking:** the PHP namespace is now `DbBackup` (was `VishalPatel\DbBackup`). Update any `use` statements.

### Added

- MIT license file.
- Test suite, code style checks and GitHub Actions workflow.
- Contributing guide and security policy.

## [1.0.0]

### Added

- `db:backup` command for gzipped MySQL/MariaDB backups with automatic pruning.
- Run history and dashboard with back up now, retry, download and delete.
