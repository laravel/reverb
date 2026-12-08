# Release Notes

## [Unreleased](https://github.com/laravel/reverb/compare/v1.15.0...main)

## [v1.15.0](https://github.com/laravel/reverb/compare/v1.14.0...v1.15.0) - 2026-12-08

### What's Changed

* Return JSON object for empty channels list by [@mkantautas](https://github.com/mkantautas) in https://github.com/laravel/reverb/pull/426
* [1.x] Unsubscribe connections only from their own channels by [@JoseHenriqueSiqueira](https://github.com/JoseHenriqueSiqueira) in https://github.com/laravel/reverb/pull/427

### New Contributors

* [@mkantautas](https://github.com/mkantautas) made their first contribution in https://github.com/laravel/reverb/pull/426
* [@JoseHenriqueSiqueira](https://github.com/JoseHenriqueSiqueira) made their first contribution in https://github.com/laravel/reverb/pull/427

**Full Changelog**: https://github.com/laravel/reverb/compare/v1.14.0...v1.15.0

## [v1.14.0](https://github.com/laravel/reverb/compare/v1.13.0...v1.14.0) - 2026-11-16

### What's Changed

* Dependency floor bump by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/420
* Handle unencodable payloads when publishing to Redis by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/421
* Close connections rejected on open by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/419
* Track open connections in a connection registry by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/422
* Limit channel subscriptions per connection and channel name length by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/423
* [1.x] Default client events to channel members by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/424

**Full Changelog**: https://github.com/laravel/reverb/compare/v1.13.0...v1.14.0

## [v1.13.0](https://github.com/laravel/reverb/compare/v1.12.0...v1.13.0) - 2026-10-19

### What's Changed

* Bump to Double v1 by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/reverb/pull/409
* Supports PHPStan 2 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/412
* Declare react/promise ^3.2 as a required dependency by [@Jonathan8312](https://github.com/Jonathan8312) in https://github.com/laravel/reverb/pull/411
* Support guzzlehttp/psr7 3.x (and Guzzle 8) by [@Jonathan8312](https://github.com/Jonathan8312) in https://github.com/laravel/reverb/pull/410
* Remove security policy in favor of the org-wide default by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/415
* Bump shivammathur/setup-php from 2.37.2 to 2.40.0 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/416
* [1.x] Scope client event membership check to the connection's application by [@iqbalhasandev](https://github.com/iqbalhasandev) in https://github.com/laravel/reverb/pull/418

### New Contributors

* [@Jonathan8312](https://github.com/Jonathan8312) made their first contribution in https://github.com/laravel/reverb/pull/411
* [@iqbalhasandev](https://github.com/iqbalhasandev) made their first contribution in https://github.com/laravel/reverb/pull/418

**Full Changelog**: https://github.com/laravel/reverb/compare/v1.12.0...v1.13.0

## [v1.12.0](https://github.com/laravel/reverb/compare/v1.11.1...v1.12.0) - 2026-09-22

* Close the connection when the WebSocket handshake fails by [@boutetnico](https://github.com/boutetnico) in https://github.com/laravel/reverb/pull/406
* Mockery to Double Converter by [@jasonmccreary](https://github.com/jasonmccreary) in https://github.com/laravel/reverb/pull/407
* Fix presence channels when scaling enabled by [@clnt](https://github.com/clnt) in https://github.com/laravel/reverb/pull/408

## [v1.11.1](https://github.com/laravel/reverb/compare/v1.11.0...v1.11.1) - 2026-08-06

* Bump actions/checkout from 7.0.0 to 7.0.1 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/396
* Prefer an identified connection when flattening channel connections by [@phuclh](https://github.com/phuclh) in https://github.com/laravel/reverb/pull/399

## [v1.11.0](https://github.com/laravel/reverb/compare/v1.10.2...v1.11.0) - 2026-06-25

* Pin GitHub Actions to commit SHAs and add Dependabot config by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/reverb/pull/383
* Bump shivammathur/setup-php from 2.37.0 to 2.37.1 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/384
* Add Dependabot cooldown of 5 days by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/reverb/pull/385
* Enable Dependabot auto-merge by [@nunomaduro](https://github.com/nunomaduro) in https://github.com/laravel/reverb/pull/386
* Bump actions/checkout from 6.0.2 to 6.0.3 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/388
* Carry socket id through pub/sub so toOthers works across servers by [@ggrinfelds](https://github.com/ggrinfelds) in https://github.com/laravel/reverb/pull/389
* Bump shivammathur/setup-php from 2.37.1 to 2.37.2 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/391
* Add `registerDevCommands` helper by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/reverb/pull/392
* Bump actions/checkout from 6.0.3 to 7.0.0 in the github-actions group by [@dependabot](https://github.com/dependabot)[bot] in https://github.com/laravel/reverb/pull/394
* Auto register dev commands by [@joetannenbaum](https://github.com/joetannenbaum) in https://github.com/laravel/reverb/pull/395

## [v1.10.2](https://github.com/laravel/reverb/compare/v1.10.1...v1.10.2) - 2026-05-10

* Use timing-safe comparison for Pusher HTTP API signature check by [@pushpak1300](https://github.com/pushpak1300) in https://github.com/laravel/reverb/pull/381

## [v1.10.1](https://github.com/laravel/reverb/compare/v1.10.0...v1.10.1) - 2026-04-30

* [1.x] perf(pusher): drop O(N²) connections() merge from pubsub hot path by [@agustinprod](https://github.com/agustinprod) in https://github.com/laravel/reverb/pull/379

## [v1.10.0](https://github.com/laravel/reverb/compare/v1.9.0...v1.10.0) - 2026-03-29

* Use singletonIf and bindIf in makePusherRouter to prevent overwriting user-defined bindings by [@andre-hoffmann](https://github.com/andre-hoffmann) in https://github.com/laravel/reverb/pull/373
* Include server path in broadcasting connection config by [@JoshSalway](https://github.com/JoshSalway) in https://github.com/laravel/reverb/pull/374

## [v1.9.0](https://github.com/laravel/reverb/compare/v1.8.1...v1.9.0) - 2026-03-20

* [1.x] Adds support for rate limiting by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/371

## [v1.8.1](https://github.com/laravel/reverb/compare/v1.8.0...v1.8.1) - 2026-03-14

* [1.x] Fix auth signature verification when using a custom server path by [@hamedelasma](https://github.com/hamedelasma) in https://github.com/laravel/reverb/pull/368

## [v1.8.0](https://github.com/laravel/reverb/compare/v1.7.1...v1.8.0) - 2026-02-21

* Restrict client whisper events to channel members by [@joshuadwire](https://github.com/joshuadwire) in https://github.com/laravel/reverb/pull/365

## [v1.7.1](https://github.com/laravel/reverb/compare/v1.7.0...v1.7.1) - 2026-02-04

* Supports Laravel 13 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/364
* Remove `Output` aliases from Laravel Reverb configuration by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/363

## [v1.7.0](https://github.com/laravel/reverb/compare/v1.6.3...v1.7.0) - 2026-01-06

* [1.x] Fixes memory leak by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/359
* Add allowed classes by [@taylorotwell](https://github.com/taylorotwell) in https://github.com/laravel/reverb/pull/360

## [v1.6.3](https://github.com/laravel/reverb/compare/v1.6.2...v1.6.3) - 2025-11-28

* Add reload command by [@barryvdh](https://github.com/barryvdh) in https://github.com/laravel/reverb/pull/355

## [v1.6.2](https://github.com/laravel/reverb/compare/v1.6.1...v1.6.2) - 2025-11-21

* [1.x] PHP 8.5 Compatibility by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/353

## [v1.6.1](https://github.com/laravel/reverb/compare/v1.6.0...v1.6.1) - 2025-11-11

* Decode the client event data if it is a valid json string by [@vunguyen-it](https://github.com/vunguyen-it) in https://github.com/laravel/reverb/pull/352

## [v1.6.0](https://github.com/laravel/reverb/compare/v1.5.1...v1.6.0) - 2025-09-07

* [1.x] Adds optional application level connection limits by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/347
* Remove re-subscription logic in scaling mode by [@ashiquzzaman33](https://github.com/ashiquzzaman33) in https://github.com/laravel/reverb/pull/346

## [v1.5.1](https://github.com/laravel/reverb/compare/v1.5.0...v1.5.1) - 2025-06-16

* Update logo by [@iamdavidhill](https://github.com/iamdavidhill) in https://github.com/laravel/reverb/pull/330
* Fix encoding of data field in presence channel events to match Pusher protocol by [@alinapotupchik](https://github.com/alinapotupchik) in https://github.com/laravel/reverb/pull/337

## [v1.5.0](https://github.com/laravel/reverb/compare/v1.4.8...v1.5.0) - 2025-03-31

* [1.x] Bump dependencies to fix tests by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/323
* [1.x] Adds support for reconnecting to Redis if disconnected by server by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/281
* [1.x] Sets X-Powered-By header by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/327
* [1.x] Fix issue with quoted string in .env when running install command by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/328

## [v1.4.8](https://github.com/laravel/reverb/compare/v1.4.7...v1.4.8) - 2025-03-16

* Allow client event without data by [@v-sulzhin](https://github.com/v-sulzhin) in https://github.com/laravel/reverb/pull/315

## [v1.4.7](https://github.com/laravel/reverb/compare/v1.4.6...v1.4.7) - 2025-03-06

* [1.x] Adds support for server path prefix by [@adrum](https://github.com/adrum) in https://github.com/laravel/reverb/pull/311

## [v1.4.6](https://github.com/laravel/reverb/compare/v1.4.5...v1.4.6) - 2025-01-28

* [1.x] Add Message Payload Validation and Improve Channel Data Handling by [@MahdiBagheri71](https://github.com/MahdiBagheri71) in https://github.com/laravel/reverb/pull/303
* Supports Laravel 12 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/304

## [v1.4.5](https://github.com/laravel/reverb/compare/v1.4.4...v1.4.5) - 2024-12-27

* [1.x] Fix tests by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/293
* [1.x] Check if channel variable isn't null when passed as a filter on channels() method in ArrayChannelManager by [@kirills-morozovs](https://github.com/kirills-morozovs) in https://github.com/laravel/reverb/pull/292

## [v1.4.4](https://github.com/laravel/reverb/compare/v1.4.3...v1.4.4) - 2024-12-06

* [1.x] Allow publishing to others only when using Redis by [@larswolff](https://github.com/larswolff) in https://github.com/laravel/reverb/pull/275
* Herd is available for Windows, this update enables certificate checki… by [@iaidan](https://github.com/iaidan) in https://github.com/laravel/reverb/pull/277
* Bugfix for PR 275 - omit socket-id if null by [@larswolff](https://github.com/larswolff) in https://github.com/laravel/reverb/pull/280

## [v1.4.3](https://github.com/laravel/reverb/compare/v1.4.2...v1.4.3) - 2024-10-31

* Test against php 8.4 by [@sergiy-petrov](https://github.com/sergiy-petrov) in https://github.com/laravel/reverb/pull/267

## [v1.4.2](https://github.com/laravel/reverb/compare/v1.4.1...v1.4.2) - 2024-10-24

* [1.x] Optionally uses control frames for handling ping and pong by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/253

## [v1.4.1](https://github.com/laravel/reverb/compare/v1.4.0...v1.4.1) - 2024-10-04

* [1.x] Re-subscribes to the scaling channel when the underlying connection is lost by [@ashiquzzaman33](https://github.com/ashiquzzaman33) in https://github.com/laravel/reverb/pull/251

## [v1.4.0](https://github.com/laravel/reverb/compare/v1.3.1...v1.4.0) - 2024-10-01

* [1.x] Implements API signature verification by [@joedixon](https://github.com/joedixon) in https://github.com/laravel/reverb/pull/252
* [1.x] Supports Laravel Prompts 0.3 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/255

## [v1.3.1](https://github.com/laravel/reverb/compare/v1.3.0...v1.3.1) - 2024-09-19

* [1.x] Supports `laravel/prompts` v0.2 by [@crynobone](https://github.com/crynobone) in https://github.com/laravel/reverb/pull/249

## [v1.3.0](https://github.com/laravel/reverb/compare/v1.2.0...v1.3.0) - 2024-09-03

* Add an activity timeout configuration option by [@zeke0816](https://github.com/zeke0816) in https://github.com/laravel/reverb/pull/241

## [v1.2.0](https://github.com/laravel/reverb/compare/v1.1.0...v1.2.0) - 2024-08-16

* Dispatch an event when channel created or removed. by [@kirills-morozovs](https://github.com/kirills-morozovs) in https://github.com/laravel/reverb/pull/242

## [v1.1.0](https://github.com/laravel/reverb/compare/v1.0.0...v1.1.0) - 2024-08-06

* Dispatch an event when a connection is pruned. by [@joekaram](https://github.com/joekaram) in https://github.com/laravel/reverb/pull/235
* [1.x] Add support for wildcard allowed origins by [@rabrowne85](https://github.com/rabrowne85) in https://github.com/laravel/reverb/pull/233
* Prevent message with data: "" taking server down by [@lee-van-oetz](https://github.com/lee-van-oetz) in https://github.com/laravel/reverb/pull/237
* Remove duplicate code by [@FeBe95](https://github.com/FeBe95) in https://github.com/laravel/reverb/pull/240

## v1.0.0 - 2024-07-02

Initial release.
