# Copilot Instructions for GitHub Issue Payments

## Project Overview

This is a **Laravel 12 + Vue 3 + Inertia.js** full-stack application that enables project owners to place bounties on GitHub issues and allows developers to claim and get paid for resolving them. Built with TypeScript, Tailwind CSS v4, and Laravel Fortify for authentication. The frontend uses shadcn/vue (reka-ui) components with the New York v4 style.

### Core Features

- **GitHub Integration**: Sync repositories and issues, manage bounties on specific issues
- **Payment Processing**: Stripe Global Payouts via Laravel Cashier for international developer payments
- **Issue Discovery**: Schema.org metadata for enhanced search and SEO
- **Event-Driven Architecture**: Heavy use of Laravel Events, Listeners, and Notifications

## Architecture

- **Backend**: Laravel 12 with Inertia.js for server-side rendering (SSR enabled on port 13714)
- **Frontend**: Vue 3 with TypeScript, using Composition API (`<script setup>`)
- **Routing**: Inertia-based SPA navigation with Laravel Wayfinder for type-safe routes
- **UI Components**: shadcn/vue (reka-ui) in `resources/js/components/ui/` (exclude from ESLint)
- **Authentication**: Laravel Fortify with two-factor authentication + Laravel Socialite for GitHub OAuth
- **Styling**: Tailwind CSS v4 via Vite plugin, dark mode support with `useAppearance` composable
- **Payment Processing**: Laravel Cashier with Stripe for subscriptions and Stripe Global Payouts for developer payments
- **External APIs**: GitHub API v3/GraphQL for repository and issue management

## Authentication

### GitHub OAuth (Laravel Socialite)

Users can sign in/register via GitHub or traditional email/password:

- **Routes**: `/auth/github` (redirect), `/auth/github/callback` (callback), `/auth/github/disconnect` (POST)
- **GitHubController**: Handles OAuth flow, creates/updates users with GitHub data
- Login/Register pages include "Continue with GitHub" button
- Dashboard shows GitHub connection status and prompts users to connect if not linked
- Users table stores: `github_id`, `github_username`, `github_token`, `github_refresh_token`

**Configuration**: Set in `.env`:
```env
GITHUB_CLIENT_ID=your_client_id
GITHUB_CLIENT_SECRET=your_client_secret
GITHUB_REDIRECT_URI=${APP_URL}/auth/github/callback
```

## Development Patterns

### Test-Driven Development (TDD)

- Write tests **before** implementing features using Pest PHP
- Follow Red-Green-Refactor cycle: failing test → implementation → refactor
- Test coverage expectations: Feature tests for all user workflows, Unit tests for Services and complex logic
- Mock external APIs (GitHub, Stripe) in tests using Laravel's HTTP fake

### Service Pattern

Business logic should be extracted into dedicated Service classes in `app/Services/`:

```php
// Example: app/Services/GitHubService.php
class GitHubService
{
    public function syncRepository(User $user, string $repoFullName): Repository
    {
        // Fetch from GitHub API, store in database
    }
    
    public function attachBountyToIssue(Issue $issue, int $amountInCents): Bounty
    {
        // Business logic for creating bounty
    }
}
```

- Controllers should be thin, delegating to Services
- Services handle: API calls, complex business logic, data transformation
- Services can be injected via constructor or resolved from container

### Event-Driven Architecture

**Heavy use of Laravel Events and Notifications:**

```php
// Example flow:
// 1. Controller action
BountyCreated::dispatch($bounty);

// 2. Listener in app/Listeners/
class NotifyInterestedDevelopers
{
    public function handle(BountyCreated $event): void
    {
        // Query developers, send notifications
    }
}

// 3. Notification in app/Notifications/
class NewBountyAvailable extends Notification
{
    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }
}
```

**Key Events to implement:**
- `BountyCreated`, `BountyIncreased`, `BountyClaimed`, `BountyCompleted`
- `IssueResolved`, `PayoutInitiated`, `PayoutCompleted`
- `RepositorySynced`, `WebhookReceived`

**Notifications:**
- Email and database channels for user notifications
- Slack/Discord webhooks for project owners (optional)
- Use notification preferences stored per user

## Key Conventions

### Route Generation (Laravel Wayfinder)

Routes are **auto-generated** by Wayfinder into `resources/js/routes/` (gitignored). Import type-safe route helpers:

```typescript
import { dashboard } from '@/routes';
import { edit } from '@/routes/profile';
import { store } from '@/routes/login';
```

Each route function returns an object with `url` property. Routes are defined in [routes/web.php](routes/web.php) and [routes/settings.php](routes/settings.php) using Laravel's `->name()` method.

### Vue Components

- Use **Composition API** with `<script setup lang="ts">`
- Import path alias: `@/*` maps to `resources/js/*`
- No multi-word component name rule (disabled in ESLint)
- Type definitions in [resources/js/types/index.d.ts](resources/js/types/index.d.ts) - use `AppPageProps<T>` for page props
- Access page props: `usePage().props` (includes `auth.user`, `name`, `quote`, `sidebarOpen`)

### Layouts

- Main authenticated layout: [resources/js/layouts/AppLayout.vue](resources/js/layouts/AppLayout.vue) → wraps `AppSidebarLayout`
- Auth layout: [resources/js/layouts/AuthLayout.vue](resources/js/layouts/AuthLayout.vue)
- Settings sub-layout: [resources/js/layouts/settings/Layout.vue](resources/js/layouts/settings/Layout.vue)
- Pass `breadcrumbs` prop for navigation context

### Inertia Controllers

- Return Inertia responses: `Inertia::render('PageName', [...props])`
- Form submissions: use Inertia's `Form` component with `@submit` handlers
- Shared data configured in [app/Http/Middleware/HandleInertiaRequests.php](app/Http/Middleware/HandleInertiaRequests.php)
- Page components in `resources/js/pages/` follow directory structure (e.g., `settings/Profile.vue`)

### Styling & Theming

- Dark mode managed by `useAppearance` composable, persisted to `localStorage` and cookie
- Initialize theme on app load: `initializeTheme()` called in [resources/js/app.ts](resources/js/app.ts)
- Sidebar state stored in `sidebar_state` cookie (unencrypted)
- Use Tailwind utilities; dark mode variants work via `dark:` prefix

## Development Workflow

### Running the App

```bash
# Full dev environment (server, queue, logs, vite)
composer dev

# SSR mode (server, queue, logs, ssr)
composer dev:ssr

# Frontend only
npm run dev

# Build for production
npm run build       # or npm run build:ssr
```

The `composer dev` script runs **concurrently** using npx: Laravel server (port 8000), queue worker, Pail logs, and Vite HMR.

### Testing

```bash
composer test       # or vendor/bin/pest
```

- Tests use Pest PHP in `tests/` directory
- Example: [tests/Feature/DashboardTest.php](tests/Feature/DashboardTest.php) - uses `RefreshDatabase` trait
- Test route helpers: `route('dashboard')` for named routes

**TDD workflow:**

```php
// tests/Feature/BountyTest.php
test('project owner can create bounty on issue', function () {
    $user = User::factory()->create();
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 10000, // cents
    ]);
    
    $response->assertRedirect();
    expect(Bounty::count())->toBe(1);
    Event::assertDispatched(BountyCreated::class);
});
```

**Mock external services:**

```php
Http::fake([
    'api.github.com/*' => Http::response(['id' => 123, 'title' => 'Test Issue']),
]);

Stripe::fake(); // Available in newer Cashier versions
```

### Code Quality

```bash
npm run lint        # ESLint with auto-fix
npm run format      # Prettier on resources/
npm run format:check

vendor/bin/pint     # PHP CS Fixer for Laravel
```

ESLint ignores: `vendor`, `node_modules`, `public`, `bootstrap/ssr`, `resources/js/components/ui/*`

## Request Validation

- Form requests in `app/Http/Requests/Settings/` (e.g., `ProfileUpdateRequest`)
- Controller example: [app/Http/Controllers/Settings/ProfileController.php](app/Http/Controllers/Settings/ProfileController.php)
- Use `$request->validated()` for safe input access

## Two-Factor Authentication

- Enabled via Fortify in [config/fortify.php](config/fortify.php)
- UI components: [components/TwoFactorSetupModal.vue](resources/js/components/TwoFactorSetupModal.vue), [components/TwoFactorRecoveryCodes.vue](resources/js/components/TwoFactorRecoveryCodes.vue)
- Composable: `useTwoFactorAuth` for QR code handling
- Routes: `two-factor.show`, `two-factor.enable`, `two-factor.confirm`, etc.

## GitHub Integration

### API Authentication

- Store GitHub OAuth tokens per user in `users` table or separate `github_accounts` table
- Use `github/github-api` or HTTP client for API calls
- Implement webhook receivers for real-time issue updates at `routes/webhooks.php`

### Data Models

```php
// Example models to create:
Repository::class // owner, name, github_id, webhook_secret
Issue::class // repository_id, github_issue_number, title, state, bounty_amount
Bounty::class // issue_id, creator_id, amount_cents, status (open/claimed/paid)
Claim::class // bounty_id, developer_id, status, proof_of_work
```

### Schema.org Metadata

Add structured data to issue pages for enhanced search:

```blade
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "MonetaryGrant",
  "name": "{{ $issue->title }}",
  "amount": {
    "@type": "MonetaryAmount",
    "currency": "USD",
    "value": "{{ $bounty->amount_dollars }}"
  }
}
</script>
```

## Payment Processing

### Laravel Cashier Setup

- **Installed**: Laravel Cashier v16 with Stripe integration
- **User Model**: Uses `Billable` trait for Stripe customer management
- **Auto-Creation**: `UserObserver` automatically creates Stripe customer when user registers
- **Configuration**: Stripe keys in `.env` (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET)

**User Creation Flow:**
```php
// When user is created (email/password or GitHub OAuth)
User::create(...) 
  → UserObserver::created() 
  → $user->createAsStripeCustomer(['name' => ..., 'email' => ...])
  → stripe_id saved to users table
```

### Stripe Global Payouts

**Important**: Global Payouts differ from Cashier's subscription focus:

```php
// app/Services/PayoutService.php
use Stripe\Payout;
use Stripe\Transfer;

class PayoutService
{
    public function initiatePayout(Claim $claim, ConnectedAccount $account): void
    {
        // Create transfer to connected account
        // Dispatch PayoutInitiated event
        // Queue notification to developer
    }
}
```

- Developers must create Stripe Connect accounts to receive payouts
- Store `stripe_account_id` on users table
- Handle payout webhooks: `payout.paid`, `payout.failed`
- Consider currency conversion and fees in bounty calculations

## Database

- Migrations in `database/migrations/` - includes two-factor columns
- SQLite by default (check `.env` for `DB_CONNECTION`)
- Factories in `database/factories/` for seeding/testing
- **Create factories for all domain models** (Repository, Issue, Bounty, Claim) for TDD

## Common Patterns

### Creating a New Feature (TDD Approach)

1. **Write the test first** in `tests/Feature/` or `tests/Unit/`
2. **Run test** - it should fail (Red)
3. **Create Service** in `app/Services/` for business logic
4. **Create/update Controller** - inject Service, keep thin
5. **Add route** with appropriate middleware
6. **Dispatch Events** for side effects (notifications, logging)
7. **Create Listeners** in `app/Listeners/` for event handling
8. **Run test** - it should pass (Green)
9. **Refactor** if needed while keeping tests green

### Creating a New Page

1. Add route in `routes/web.php` or `routes/settings.php` with `->name('page.name')`
2. Create Vue component in `resources/js/pages/` (e.g., `Dashboard.vue`)
3. Import Wayfinder-generated route: `import { pageName } from '@/routes';`
4. Use layout: `<AppLayout>` or `<AuthLayout>`
5. Set page title: `<Head title="Page Title" />`

### Forms with Inertia

```vue
<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { store } from '@/routes/example';

const form = Form({
  field: '',
});

const submit = () => form.post(store().url);
</script>
```

### Utility Functions

- `urlIsActive(href, currentUrl)` - check if URL matches current page
- `toUrl(href)` - convert route helper to string URL
- Located in [resources/js/lib/utils.ts](resources/js/lib/utils.ts)

## Important Files

- [vite.config.ts](vite.config.ts) - Wayfinder config with `formVariants: true`
- [components.json](components.json) - shadcn/vue configuration
- [tsconfig.json](tsconfig.json) - TypeScript paths, includes globals
- [.gitignore](.gitignore) - Note auto-generated directories: `resources/js/{actions,routes,wayfinder}`
