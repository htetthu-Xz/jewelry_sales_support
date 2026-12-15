# Stage 5 functional verification

Verified on Htetthu-Xeno on 15 December 2026. All times are Yangon time, UTC+06:30. The application revision was e8f05c5799885be7e527a02dbf4cd75386b85ebd. The initial worktree and index were clean, and the repository had zero remotes.

XZ authorized unprivileged functional verification and a necessary test addition. Browser admin authentication and persistent accounts await separate approval. Foundation acceptance and independent review remain pending.

## Automated evidence

Before PHP tests, a read-only bootstrap using PHPUnit's environment configuration verified testing mode, uncached configuration, MySQL at 127.0.0.1:3306, the selected jewelry_sales schema on Htetthu-Xeno, an InnoDB users table, and array session/cache stores. Synthetic accounts use transactions with rollback in finally and post-rollback absence assertions. No migration or reset ran.

The existing coverage lacked an assertion for the admin flag's database default and mass-assignment protection. A single test was added to tests/Feature/AdminAuthenticationTest.php, using the existing rollback-only fixture helper. It refreshes the inserted account, asserts false, verifies is_admin is unfillable, and verifies fill cannot change it.

| Scenario | Evidence | Result |
| --- | --- | --- |
| Guest dashboard and root redirect | Guest feature test | Passed |
| Generic invalid credentials and no password flash | Non-admin rejection and wrong-password tests | Passed |
| Invalid field validation | Invalid input test checks email error and no password flash | Passed |
| Throttle and timed recovery | Five wrong attempts, throttled next attempt, success after test time advance | Passed |
| Admin login and session rotation | Admin login feature test | Passed |
| Non-admin dashboard | Authenticated non-admin receives 403 | Passed |
| Default false and guarded admin flag | Added test_admin_flag_defaults_to_false_and_cannot_be_mass_assigned | Passed |
| Revoked access on next request | Database revocation within the transaction, guard reload, 403 | Passed |
| POST sign-out after revocation | Redirect, guest state, renewed session identifier and CSRF token | Passed |
| No registration or GET logout | Registration 404, GET logout 405 | Passed |

php artisan test passed 7 tests and 98 assertions, including 6 authentication feature tests and 1 existing scaffold test. These tests use array sessions and bypass request-forgery validation under Laravel's test environment. They establish no browser cookie or real CSRF continuity claim.

The incremental Vite build passed using installed packages. Both dictionaries have exactly 26 matching, referenced keys. Deployed assets were app-DTirBTNm.css and app-DwTOY3cq.js.

Pint ran with --test and failed on existing formatting in four files. No formatting correction was applied.

| File | Reported rules |
| --- | --- |
| app/Http/Controllers/AdminSessionController.php | line_ending, unary_operator_spaces, not_operator_with_successor_space |
| app/Models/User.php | line_ending, single_blank_line_at_eof |
| database/migrations/2026_12_15_000001_add_is_admin_to_users_table.php | class_definition, line_ending, braces_position |
| routes/web.php | line_ending |

## Actual Laragon browser evidence

The hostname resolved to 127.0.0.1 and its vhost document root was the project's Laravel public directory. Only the Codex in-app browser was used. Visiting /dashboard as a guest displayed /login.

The live sign-in was checked at measured 1440 × 900 and 390 × 844 in both English and Myanmar. The accepted reference remains docs/design-preview/index.html.

| Viewport | Locale | Required-field feedback | Invalid sign-in POST | Redirect GET | Visible result |
| --- | --- | --- | --- | --- | --- |
| 1440 × 900 | English | Empty email blocked submission and focused email | 13:08:09, 302 | 13:08:10, 200 | Generic English credential error |
| 1440 × 900 | Myanmar | Empty email blocked submission and focused email | 13:08:13, 302 | 13:08:13, 200 | Generic Myanmar credential error |
| 390 × 844 | English | Empty email blocked submission and focused email | 13:08:23, 302 | 13:08:23, 200 | Generic English credential error |
| 390 × 844 | Myanmar | Empty email blocked submission and focused email | 13:08:26, 302 | 13:08:27, 200 | Generic Myanmar credential error |

Four ordinary synthetic invalid submissions returned to /login. No 419 or throttle response appeared. Timestamps and status codes were projected from local Apache records without storing headers, bodies or raw traces.

At each viewport and locale, two Show/Hide cycles plus language switches completed before the invalid submission. Masking returned to password type and keyboard Tab reached the submit button with visible focus. An additional phone check confirmed both fields remained populated at every transition across four toggles and alternating languages. Precise hidden input equality remains unverified because the browser tool redacts field values. Input values were omitted from this record.

Screenshots showed the warm-white surfaces, charcoal text and restrained bronze action. Myanmar glyphs and wrapping rendered legibly. Both viewports and locales had no measured horizontal overflow. The focused phone submit button showed a visible outline.

Error feedback has role=alert in the live page. Actual spoken announcement and timing after the full document navigation remain unverified because no screen-reader observation was available. Fields are visibly labeled. Error feedback is not linked to the fields with aria-describedby and does not move focus to an error summary.

Paste was not exercised. The available browser paste interface changes the clipboard, conflicting with the verification constraint. Synthetic values were entered using locator fill.

## Contrast findings

Ratios were calculated from live computed foreground/background colors using sRGB relative luminance. Transparent text backgrounds were evaluated against their visible surface.

| Text | Approximate ratio |
| --- | --- |
| Body on warm workspace | 12.83 |
| Field labels on surface | 14.47 |
| Form note on surface | 4.72 |
| Primary button text | 5.22 |
| Error text | 7.92 |
| Show/Hide text | 7.06 |

These sampled text pairs exceed 4.5. The source placeholder color #aaa69d on white is approximately 2.4 and falls below that threshold. This is a documented contrast defect. Placeholder text is supplemental to visible labels. Input boundaries, every secondary text pair, hover states and all focus contrasts have not received a complete contrast audit.

## Remaining gaps

Pint formatting and placeholder contrast require correction under a separate implementation authorization. The shared Blade error fallback after server-only validation was not reworked in this task. Browser-native required feedback passed, while the automated invalid-field test verifies server session errors only.

Authenticated browser admin sign-in, dashboard rendering and interactions, browser logout, revocation and non-admin browser behavior remain pending separate approval. Their automated results are recorded above. The static preview supplies visual reference evidence only.

This record completes the authorized unprivileged verification portion. It does not grant foundation signoff.
