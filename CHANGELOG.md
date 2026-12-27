# Changelog

## [1.6.6](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.5...v1.6.6) (2026-12-27)


### Bug Fixes

* mark queued optimize jobs as failed when a table fails ([ae9e295](https://github.com/gigerIT/laravel-mysql-optimize/commit/ae9e29510ae2033f2391af5f8f37818573cca37a))
* mark queued optimize jobs as failed when a table fails ([7153571](https://github.com/gigerIT/laravel-mysql-optimize/commit/7153571ab0d8285f4abd49f01b8f5809afe3f2ab)), refs [#48](https://github.com/gigerIT/laravel-mysql-optimize/issues/48)

## [1.6.5](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.4...v1.6.5) (2026-12-27)


### Bug Fixes

* detect db:optimize failures independent of the server language ([8255467](https://github.com/gigerIT/laravel-mysql-optimize/commit/82554679743aba206deb09e83a5038d6e2b7d96a))
* detect db:optimize failures independent of the server language ([8a17a07](https://github.com/gigerIT/laravel-mysql-optimize/commit/8a17a07b4512932adad9121ac37e485f0d0bafba)), refs [#44](https://github.com/gigerIT/laravel-mysql-optimize/issues/44)

## [1.6.4](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.3...v1.6.4) (2026-12-27)


### Bug Fixes

* report failed synchronous db:optimize runs with a failing exit code ([4ecc4d9](https://github.com/gigerIT/laravel-mysql-optimize/commit/4ecc4d9f366ffc93fe6c6f9d71e6b0b34d10a20b))
* report failed synchronous db:optimize runs with a failing exit code ([ce3ffad](https://github.com/gigerIT/laravel-mysql-optimize/commit/ce3ffadf6a95443a4904513b3455714ec9ebf9a7)), refs [#44](https://github.com/gigerIT/laravel-mysql-optimize/issues/44)

## [1.6.3](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.2...v1.6.3) (2026-12-27)


### Bug Fixes

* skip MariaDB sequences when optimizing tables ([bf7f068](https://github.com/gigerIT/laravel-mysql-optimize/commit/bf7f068e08c83a55ccfcf8e4ce13e2f092c63668)), refs [#41](https://github.com/gigerIT/laravel-mysql-optimize/issues/41)
* skip views and sequences when optimizing tables ([34b540a](https://github.com/gigerIT/laravel-mysql-optimize/commit/34b540a19fa7bc54d32a43357c42b6c90212ed89))
* skip views when optimizing tables ([306231e](https://github.com/gigerIT/laravel-mysql-optimize/commit/306231e7f864a548be3106be076e511299b2be75)), refs [#38](https://github.com/gigerIT/laravel-mysql-optimize/issues/38)

## [1.6.2](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.1...v1.6.2) (2026-12-27)


### Bug Fixes

* report already up-to-date tables as successful ([7b508cf](https://github.com/gigerIT/laravel-mysql-optimize/commit/7b508cf2ca10be02a3bbe2af5bd41e341a4b5e00))
* report already up-to-date tables as successful ([4a1387c](https://github.com/gigerIT/laravel-mysql-optimize/commit/4a1387cc58f1d45ba164b14150e005f81581f58f))

## [1.6.1](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.6.0...v1.6.1) (2026-07-23)


### Miscellaneous Chores

* **deps:** bump actions/checkout from 6 to 7 ([7cce45d](https://github.com/gigerIT/laravel-mysql-optimize/commit/7cce45d16578beadedc1a26a6566d350275ae02b))

## [1.6.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.5.1...v1.6.0) (2026-07-13)


### Features

* **queue:** harden optimizer execution ([f7cc150](https://github.com/gigerIT/laravel-mysql-optimize/commit/f7cc150160c9090074aa6fbc117ba21ada7d0e31))


### Bug Fixes

* **ci:** probe Redis with PhpRedis ([078951c](https://github.com/gigerIT/laravel-mysql-optimize/commit/078951c5e4ab35f2f24462087ffaa4f7feb3f426))

## [1.5.1](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.5.0...v1.5.1) (2026-05-06)


### Miscellaneous Chores

* **ci:** add PHP 8.5 to CI matrix ([c08be8e](https://github.com/gigerIT/laravel-mysql-optimize/commit/c08be8ea34412c661b02e8e647d9a748a9684816))

## [1.5.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.4.0...v1.5.0) (2026-05-04)


### Features

* Laravel 13 support ([59cc417](https://github.com/gigerIT/laravel-mysql-optimize/commit/59cc417d8d3bd3efd8588390ac6c9d83592b4c1f))


### Miscellaneous Chores

* **deps:** bump actions/checkout from 4 to 6 ([bf1f09f](https://github.com/gigerIT/laravel-mysql-optimize/commit/bf1f09f2fea8b1bf9a13f82841bc4bf8e7cb0473))
* **deps:** bump actions/checkout from 4 to 6 ([5223375](https://github.com/gigerIT/laravel-mysql-optimize/commit/522337551fb9ffc3c3fda1a9bd262309466f28d3))
* **deps:** bump googleapis/release-please-action from 4 to 5 ([6c3905b](https://github.com/gigerIT/laravel-mysql-optimize/commit/6c3905be49d7b8158ae719006fb73973c0f8e97b))
* **deps:** bump googleapis/release-please-action from 4 to 5 ([44237e5](https://github.com/gigerIT/laravel-mysql-optimize/commit/44237e5eb3a3835ad338b1f3bd1ccf4b668bc336))
* **deps:** bump ramsey/composer-install from 3 to 4 ([0e58420](https://github.com/gigerIT/laravel-mysql-optimize/commit/0e5842055ab64d874a1967fabbfa7b594ad12d78))
* **deps:** bump ramsey/composer-install from 3 to 4 ([b47c6ce](https://github.com/gigerIT/laravel-mysql-optimize/commit/b47c6ce3beb3504ff88444f42d19b74214db31ff))

## [1.4.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.3.0...v1.4.0) (2026-02-15)


### Features

* add backoff property to OptimizeTablesJob to prevent concurrent executions ([1a9da96](https://github.com/gigerIT/laravel-mysql-optimize/commit/1a9da9696da51d1d3d3d1cba7b33cc7464c856be))


### Miscellaneous Chores

* **deps-dev:** bump laravel/pint from 1.25.1 to 1.26.0 ([8989ed7](https://github.com/gigerIT/laravel-mysql-optimize/commit/8989ed7d85c7a894f5e277b98d1f3aa6b1a6e07a))
* **deps-dev:** bump laravel/pint from 1.25.1 to 1.26.0 ([3d58b6a](https://github.com/gigerIT/laravel-mysql-optimize/commit/3d58b6ac1aefab54502c3e5c789657b7279ddbe2))
* **deps:** bump illuminate/bus from 12.37.0 to 12.40.2 ([3d05dce](https://github.com/gigerIT/laravel-mysql-optimize/commit/3d05dce57e70fa3ad8c9740276756d1581887da5))
* **deps:** bump illuminate/bus from 12.37.0 to 12.40.2 ([34f3c4e](https://github.com/gigerIT/laravel-mysql-optimize/commit/34f3c4ed7baddf5509da9633f42cc3a04f73f3f3))
* **deps:** bump illuminate/console from 12.37.0 to 12.40.2 ([4fa1c20](https://github.com/gigerIT/laravel-mysql-optimize/commit/4fa1c2058f3b9b2b6bb4559965d961c408e8015b))
* **deps:** bump illuminate/console from 12.37.0 to 12.40.2 ([666dd98](https://github.com/gigerIT/laravel-mysql-optimize/commit/666dd98c42bef0e7b721e376f4ec3a84b70f2fa5))
* **deps:** bump illuminate/database from 12.37.0 to 12.40.2 ([29afea9](https://github.com/gigerIT/laravel-mysql-optimize/commit/29afea985b87355d1fb9b80e44c43f4aa2b64046))
* **deps:** bump illuminate/database from 12.37.0 to 12.40.2 ([c5d8bb9](https://github.com/gigerIT/laravel-mysql-optimize/commit/c5d8bb98224b412f6c05b4794e13cd0f350ffc03))
* **deps:** bump illuminate/queue from 12.37.0 to 12.40.2 ([d4ad553](https://github.com/gigerIT/laravel-mysql-optimize/commit/d4ad553ce366fb3018f8dbb09249fca0caaa67cc))
* **deps:** bump illuminate/queue from 12.37.0 to 12.40.2 ([a82301a](https://github.com/gigerIT/laravel-mysql-optimize/commit/a82301a5946e7d0a32670efe1ab2730655a9c438))

## [1.3.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.2.2...v1.3.0) (2025-11-10)


### Features

* enhance OptimizeTablesJob with unique job duration and improved logging details ([cb49478](https://github.com/gigerIT/laravel-mysql-optimize/commit/cb49478004d6b49787aa69d215543040e654231b))

## [1.2.2](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.2.1...v1.2.2) (2025-10-22)


### Bug Fixes

* composer json & add mariadb to composer.json dependencies for improved database support ([6ef292a](https://github.com/gigerIT/laravel-mysql-optimize/commit/6ef292a61f5777047c61ce5dcb64902e75d5b8b8))

## [1.2.1](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.2.0...v1.2.1) (2025-10-22)


### Bug Fixes

* update OptimizeTablesJob to increase retry attempts to 3, improve logging consistency, and add unique ID generation for job instances ([d81dc96](https://github.com/gigerIT/laravel-mysql-optimize/commit/d81dc96280cbdefeb0df1e7a42473b85ac6888ce))

## [1.2.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.1.0...v1.2.0) (2025-06-23)


### Features

* make job unique to prevent parallel executions ([5196d32](https://github.com/gigerIT/laravel-mysql-optimize/commit/5196d327b1436ac73d71b4b4761b5fc9b5ec7ccf))

## [1.1.0](https://github.com/gigerIT/laravel-mysql-optimize/compare/v1.0.0...v1.1.0) (2025-05-27)


### Features

* queueable optimization ([f63c729](https://github.com/gigerIT/laravel-mysql-optimize/commit/f63c7298fbf47f954158be6685ee2aacf55b53d6))

## 1.0.0 (2025-05-27)


### Features

* Add CI and release workflows for automated testing and deployment ([95c1222](https://github.com/gigerIT/laravel-mysql-optimize/commit/95c1222fe186a8aa8458155be39d8a1924957cc9))
* Add CI workflow for automated testing and release management ([66e8b60](https://github.com/gigerIT/laravel-mysql-optimize/commit/66e8b60c69775a137d59552866238376e1e1254f))


### Bug Fixes

* CI ([8f8c894](https://github.com/gigerIT/laravel-mysql-optimize/commit/8f8c8940295b68c5f5304c9ed8260ddf33c5c4a6))
