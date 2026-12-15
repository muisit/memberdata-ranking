# Changelog

## 1.2.0 - 2026-12-15

### MD-4: Fix deployment
- Replaced `deploy_to_wordpress` with the new `build_release` script: translation updates, front-end build in a node:24 container, DEBUG stripping, plugin zip packaging and GitHub release publishing.

### MD-5: Test suites opzetten
- Added basic Vitest unit tests and `doc/TESTING.md`.

### MD-6: Opzet test omgeving
- Added the `build_plugin` script for building the plugin zip (build-only part of the pipeline) and `doc/DEPLOY.md` describing deployment to the WordPress test environment.

### MD-7: Input formulier voor poules
- Added a poule sheet input form (PouleSheetDialog) with hardcoded standard poule orders and matching unit tests.
