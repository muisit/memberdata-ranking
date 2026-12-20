# Changelog

## 1.3.2 - 2026-12-20

### Release pipeline
- Added a tag-triggered GitHub Actions release pipeline (`release.yml`) that builds and publishes the release zip assets for the WordPress.org plugin repository updater.
- `ci-build` now always creates the `.pot` translation template.
- Added `doc/RELEASE.md` describing the new release procedure.
- Removed the obsolete `build_release` script.

## 1.3.1 - 2026-12-20

### RepoUpdater headers
- Added `Update URI` and `Release Asset` plugin headers pointing at the GitHub repository, so the plugin updater can find and install new release zip assets.

## 1.3.0 - 2026-12-17

### MD-9: Merge ranking rows
- When merging two members on a sheet with rank-type cells, mergeable rank values are cleared in the merge form (always, even when equal).
- After the merge the retained member keeps its rank value (copied from the other row when only that row has an entry); results of the merged-away member are reassigned to the retained ID and only matches after the reassigned match are marked dirty, for manual recalculation.


## 1.2.0 - 2026-12-15

### MD-4: Fix deployment
- Replaced `deploy_to_wordpress` with the new `build_release` script: translation updates, front-end build in a node:24 container, DEBUG stripping, plugin zip packaging and GitHub release publishing.

### MD-5: Test suites opzetten
- Added basic Vitest unit tests and `doc/TESTING.md`.

### MD-6: Opzet test omgeving
- Added the `build_plugin` script for building the plugin zip (build-only part of the pipeline) and `doc/DEPLOY.md` describing deployment to the WordPress test environment.

### MD-7: Input formulier voor poules
- Added a poule sheet input form (PouleSheetDialog) with hardcoded standard poule orders and matching unit tests.
