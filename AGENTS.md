<laravel-boost-guidelines>
=== .ai/praxcamp rules ===

## Praxcamp

Praxcamp (praxcamp.com) is a tech learning platform: **Learn tech from zero.** Small steps, real projects, a portfolio you can share. Learners work through **Builds** (hands-on projects made of Steps), **Courses**, **Playlists** and **Paths**, then publish **Showcases** to a **Portfolio**. The **Zero Path** is the starter Path for absolute beginners. Access is sold only as **Day Pass** and **Week Pass** time windows; free Builds and free-preview Steps remain. Approved mentors and the superadmin publish content; public pages promote Beth, the learning companion, not mentor recruitment, and mentor applications stay behind sign-in.

- **Product source of truth:** `docs/PRODUCT.md`. Before any feature task, read sections 1-4 (what Praxcamp is, principles, glossary, roles) and the section for the feature you are touching. If an item is marked OPEN, ask the owner instead of guessing, then log the answer in section 15.
- **UI work:** load the `praxcamp-ui` skill first (palette, tokens, components, mobile and desktop layouts). Use only the glossary vocabulary (Path, Course, Build, Step, Playlist, Showcase, Portfolio, Checkpoint, Studio, Mentor, Zero Path); never name or imitate other learning platforms, and do not add camp metaphors.
- **Public pages:** use server-rendered Blade on the shared public layout. Social proof renders only from real records. Never reuse another product's copy or visuals. The goal box makes no AI call before sign-up. The public navbar theme toggle uses the Xmas tree by default and can be switched to a two-cord electric lamp or a sun/moon toggle in Admin > Settings.
- **Light and dark UI:** support light and dark mode with semantic tokens from the `praxcamp-ui` skill; never use raw colours or `dark:` overrides.
- **Fonts:** Bricolage Grotesque for UI and headings, JetBrains Mono for code. Fonts are self-hosted only; keep the latin, latin-ext and vietnamese faces because ₦ and Yoruba/Igbo letters depend on them.
- **Passes:** access is sold only as time-boxed passes (Day Pass ₦2,000 / 24h, Week Pass ₦12,000 / 7 days; prices are editable data). No renewals. A learner with an active pass cannot buy another until it ends; only a superadmin-granted pass queues after the active one. Free content, free-preview Steps, and learners' own Showcases, Portfolio and saved responses stay open.
- **Mentors are paid outside the app:** never build mentor prices, commission, wallets, ledgers, withdrawals, payout accounts or earnings screens. Build the superadmin mentor usage report instead.
- **Content review:** all mentor/publisher Builds, Courses, Playlists, Paths and AI-generated drafts require superadmin approval before public. The review queue supports approve, decline with a note, and account ban. Existing published content stays public until republished.
- **Authentication:** Google is the primary sign-in through `laravel/socialite` with basic scopes only. Never store Google tokens, request extra scopes, or trust an unverified Google email. Email/password accounts verify with a branded 6-digit OTP; optional password setup and password reset also use single-use 6-digit codes, never links. Avatars are copied from `googleusercontent.com` hosts into our storage, never hotlinked.
- **Payments (Bachs.io):** read `docs/integrations/bachs-io/` before writing payment code. Do not invent endpoints, fields or webhook formats. Amounts are integer kobo; webhooks are signature-verified and idempotent. One order buys one pass.
- **AI features:** Laravel AI SDK with the project's custom provider, behind one gateway interface, queued, with structured output validated against the Block schema in `docs/PRODUCT.md` section 8.
- **Access control:** the server checks free access or an active pass before sending any Step content; learners' own Showcases and Portfolio are never locked. Use Policies for every model.
- **Working style:** plan first for anything touching money, auth or the data model; keep changes small; add tests for passes, orders, access and policies; run Pint and the tests before finishing; do not add packages without saying why. Record durable decisions as project rules with Boost's `record-rule` tool.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
