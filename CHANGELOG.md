# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.7.0 Under development

- refactor: resolve the worker request limit once for the loop and the debugger, keeping cleanup ahead of both stop conditions.
- feat!: require PHP `8.4` and PSR Bridge `^0.7`, and adopt `php-forge/coding-standard` `^0.4` with its PHP 8.4 rules.

## 0.6.2 December 27, 2026

- fix: shorten both request limits shown by the debugger to `Worker restart` and `Thread restart`, with values that name the unit.

## 0.6.1 December 26, 2026

- feat: describe the server version and both request limits to the Runtime panel of the debugger through the PSR bridge.

## 0.6.0 December 23, 2026

- chore!: require PSR Bridge `^0.6`, whose request and uploaded files read only the attached PSR-7 request.

## 0.5.0 December 05, 2026

- docs: align `README.md` badges and Security section with the standard, add skill prompts, contracts and Codex metadata, and add Scorecard.
- ci: update shared workflows to `v2.0.6` and add PHP `8.6`.
- ci: use shared quality and security defaults and remove redundant local linter configuration and Composer scripts.
- chore: require PSR Bridge `^0.5.1`, document adapter `^0.5` installation, and pass `GITLEAKS_LICENSE` to the read-only security job.

## 0.4.1 October 23, 2026

- ci: update markdown linting configuration and remove obsolete files.
- docs/ci: declare skill source and auto-sync trusted skills via Composer; pin workflows to `yii2-framework/actions` `v2.0.1` release commit.
- chore: standardize Composer scripts, linter configurations and testing guide with the template; version skill discovery links.
- docs: improve FrankenPHP documentation and package metadata.

## 0.4.0 October 17, 2026

- fix: complete the Yii/PSR lifecycle; update PHP/Yii and tooling requirements, require stable PSR Bridge 0.4, keep worker examples private, and fix HEAD, worker, skill, docs, and CI.

## 0.3.0 February 28, 2026

- fix: update `FrankenPHP` constructor to `bootstrapContainer()` before worker instantiation.
- fix: move PSR7 resolution to `FrankenPHP::run()` method and remove application container bootstrapping from the runner loop to keep application initialization inside `Application` class.

## 0.2.0 February 20, 2026

- refactor: rename PSR bridge references `yii2-extensions/psr-bridge` from `StatelessApplication` to `Application` across code and documentation.
- build(deps): update `yii2-extensions/psr-bridge` to `0.2.0` in `composer.json`.

## 0.1.2 January 27, 2026

- docs: add `phpstan` type hints for `StatelessApplication` in `FrankenPHP` and `TestCase` classes.
- docs: update examples in `testing.md` for running Composer script with arguments.
- docs: update command syntax in `testing.md` to remove redundant 'run' prefix for Composer scripts.
- docs: update command syntax in `development.md` and `testing.md` for clarity and consistency.
- chore: update Rector command in `composer.json` to remove unnecessary 'src' argument.

## 0.1.1 January 25, 2026

- chore: add `php-forge/coding-standard` to development dependencies for code quality checks and add support `PHP 8.5`.

## 0.1.0 October 08, 2025

- feat: initial development release.
