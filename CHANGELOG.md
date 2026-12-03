ApiServer 1.3 - 2026.12.03
===========================================================
* [fix] Discard output of other modules (PHP notices, Xdebug messages...) before API responses
* [refactor] Apply Rector suggestions

ApiServer 1.2 - 2026.11.20
===========================================================
* [fix] Exact dashboard statistics and working clear button, calls counted as succeeded or failed
* [docs] Update dashboard statistics in user guide

ApiServer 1.1 - 2026.11.15
===========================================================
* [fix] Cache and calls limit constants names, cache lifetime fallback
* [lang] Fix typos
* [fix] Errors are sent with a real HTTP status code
* [docs] Add a user guide in French, with screenshots

ApiServer 1.0 - 2026.11.11
===========================================================
* Add raw endpoints support (request body, raw response, verified user)

ApiServer 0.16 - 2026.11.11
===========================================================
* Use typed cursor method, update requirements in README

ApiServer 0.15 - 2026.11.09
===========================================================
* Use Dotclear 2.40 typed cursor and widget methods

ApiServer 0.14 - 2026.11.08
===========================================================
* Code formatting (Rector)
* Fix anonymous API calls (log message must be a string since Dotclear 2.40)

ApiServer 0.13 - 2026.11.07
===========================================================
* App::auth()->userID() returns only string since 2.40
* Add Claude to contributors
* Move users rate limits from user options to user preferences

ApiServer 0.12 - 2026.11.05
===========================================================
* Fix deprecated user options
* Code review (PHPStan strict rules)

ApiServer 0.11 - 2026.08.12
===========================================================
* Bump Dotclear from 2.36 to 2.39 (metarecord methods)

ApiServer 0.8 - 2025.09.08
===========================================================
* Bump Dotclear from 2.34 to 2.36
* Use TraitProcess

ApiServer 0.7 - 2025.06.26
===========================================================
* Add icon
* Standardize backend blocs

ApiServer 0.6 - 2025.06.23
===========================================================
* Add API usage to dashboard

ApiServer 0.5 - 2025.06.22
===========================================================
* Add option to set user permission on registration
* Use custom timestamp for cache, token, rate timers

ApiServer 0.4 - 2025.04.21
===========================================================
* Require PHP 8.3
* Require Dotclear 2.34
* Add constant to set custom cache lifetime
* Add constant to set default calls limit
* Add way to reset anonymous API call limit
* Use per blog cache folder
* Fix request URI
* Various fixes

ApiServer 0.3 - 2025.04.07
===========================================================
* Require PHP 8.3
* Require Dotclear 2.34
* No more needs of plugin FrontendSession
* Allow anonymous queries
* Various fixes

ApiServer 0.2 - 2025.04.05
===========================================================
* Require PHP 8.3
* Require Dotclear 2.34
* Require plugin FrontendSession 0.14
* Add some endpoints helpers

ApiServer 0.1 - 2025.04.05
===========================================================
* Require PHP 8.3
* Require Dotclear 2.34
* Require plugin FrontendSession 0.12