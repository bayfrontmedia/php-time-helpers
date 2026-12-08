# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [2.4.0] - 2026.12.08

### Added

- Added PHPUnit tests, PHPStan analysis and a GitHub Actions workflow.
- Tested up to PHP v8.5.

### Changed

- Requires the `ctype` PHP extension.
- `toTimezone` and `toIso8601` treat numeric strings which are not a valid date/time format as timestamps.
- `isTimezone` caches the list of timezone identifiers.
- `stopwatch` uses the monotonic `hrtime` clock.
- Documented that strings without a timezone are interpreted using the default timezone.
- Documented that the `last*` and `next*` methods reset the time to `00:00:00` when the given date is not returned as-is.
- Documented thrown exceptions.

### Fixed

- `getReadTime` returns `0` when `$wpm` is `0`, instead of throwing a `DivisionByZeroError`.
- `inPast`, `inFuture`, `isBefore`, `isAfter`, `isWeekday` and `isWeekend` return `false` when a date/time cannot be parsed.

### Removed

- Removed dependency on `bayfrontmedia/php-array-helpers`.

## [2.3.0] - 2025.11.06

### Added

- Added methods:
  - `isWeekday`
  - `isWeekend`
  - `getRandomDate`
  - `lastMonday`
  - `lastTuesday`
  - `lastWednesday`
  - `lastThursday`
  - `lastFriday`
  - `lastSaturday`
  - `lastSunday`
  - `nextMonday`
  - `nextTuesday`
  - `nextWednesday`
  - `nextThursday`
  - `nextFriday`
  - `nextSaturday`
  - `nextSunday`

## [2.2.0] - 2025.04.10

### Added

- Added `toIso8601` method.

## [2.1.0] - 2025.02.11

### Added

- Added `toTimezone` method.

## [2.0.1] - 2024.12.23

### Added

- Tested up to PHP v8.4.
- Updated GitHub issue templates.

## [2.0.0] - 2023.01.26

### Added

- Added support for PHP 8.

## [1.1.1] - 2022.01.25

### Changed

- Fixed bug in `humanArray` method.
- Minor documentation updates.

## [1.1.0] - 2020.09.08

### Added

- Added the `stopwatch` method.

## [1.0.0] - 2020.07.27

### Added

- Initial release.