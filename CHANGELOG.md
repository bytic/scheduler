# Changelog

## 2.1.1 - Unreleased

### Fixed

- A change to `scheduler.php` takes effect at once. The events were cached for a year.

## 2.1.0 - 2026-12-31

### Added

- The driver `symfony`: a worker of Symfony Scheduler runs the event. See the README.
- The command `schedule:work`, such a worker for applications without FrameworkBundle.
