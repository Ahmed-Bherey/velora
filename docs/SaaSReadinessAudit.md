# SaaS Readiness Audit
**Generated:** 2026-06-11  
**Score: 41 / 100**

---

## Evaluation Framework

A SaaS product requires: multi-tenancy, subscription billing, plan enforcement, self-service onboarding, isolation of tenant data, usage metering, and reliable billing workflows. Scores below reflect what is actually implemented vs. what is needed.

---

## 1. Multi-Tenancy Readiness — 55/100

### What Exists
- `restaurant_id` is present on virtually every table: orders, reservations, menu_items, staff_profiles, subscriptions, events, etc.
- Restaurants are isolated by FK — one restaurant's data is not mixed with another's at the query level (assuming correct `where restaurant_id = ?` scoping, which the code does apply).
- Roles and policies limit who can manage a restaurant.

### What Is Missing
- **No middleware-level tenant scoping.** Every controller manually scopes queries by restaurant_id. If any controller forgets (and several do — see security audit), data leaks across tenants.
- **No global scope on models.** There is no `RestaurantScope` or similar global Eloquent scope to automatically filter queries. This is a common source of tenant data leakage bugs.
- **No tenant context object.** There is no `CurrentTenant` singleton or `TenantMiddleware` that sets the active tenant from the URL/token and automatically scopes queries.
- **User → Restaurant relationship is one-to-one (owner only).** An owner can only own one restaurant based on `User::restaurants()` hasMany — but the `restaurant_owner` role doesn't enforce this, and there's no clear multi-restaurant owner scenario handled.
- **Super-admin panel is minimal** — 4 admin endpoints. No tenant management UI/API (create/suspend/terminate restaurants, view all tenants).

---

## 2. Subscription Readiness — 30/100

### What Exists
- `plans` table with tiers (basic/professional/enterprise), monthly/yearly pricing, limits.
- `subscriptions` table with status, billing cycle, trial period.
- `SubscriptionService` creates subscriptions and handles cancel/upgrade.
- `enforceLimit()` checks branch and table count against plan.
- 14-day trial auto-applied.

### What Is Missing
- **No payment integration for subscriptions.** `subscribe()` creates a database record but never charges the restaurant. Restaurants get features for free indefinitely.
- **No recurring billing.** No cron job, no Stripe/Paddle webhook to renew subscriptions. Once the trial ends (`trial_ends_at`), nothing automatically expires it or bills the customer.
- **No grace period handling.** The `past_due` status exists in the enum but is never set.
- **`enforceLimit()` is never called from endpoints.** Branch creation (`BranchController::store()`) and table creation do not call `enforceLimit()`. Plan limits are checked nowhere in the request cycle.
- **Feature flags not enforced.** `plans.features` JSON column exists but is never read. A basic-tier restaurant can use enterprise features.
- **No dunning process.** No retry logic for failed subscription payments, no email reminders.
- **No plan change proration.** `upgrade()` just calls `subscribe()` which cancels the old subscription and starts a new one — no credit for unused time.

---

## 3. Billing Readiness — 15/100

### What Exists
- Payment entity infrastructure (payments, invoices, payment_logs, refunds).
- Gateway enum: Paymob, Stripe, Fawry, Cash.
- Invoice generation on payment confirmation.

### What Is Missing
- **All three payment gateways are stubs.** Paymob, Stripe, and Fawry methods return TODO responses with null keys. No restaurant can pay for a subscription with any real money.
- **No subscription billing loop.** No mechanism to charge restaurants on a monthly/yearly cycle.
- **No invoice delivery.** Invoices are created in the database but never emailed to customers.
- **Tax is hardcoded.** 14% is Egypt VAT. A SaaS must support multiple tax configurations.
- **No billing portal.** No endpoint for a restaurant owner to view their billing history, update payment method, or download invoices.
- **Webhook is insecure.** The only mechanism for a gateway to confirm payment is unauthenticated (see SecurityAudit.md).

---

## 4. Scalability — 60/100

### Strengths
- Queue infrastructure is in place (jobs table, failed_jobs table). Background processing is architecturally ready.
- Events/Listeners use standard Laravel event system — can be queued easily.
- Broadcasting channel definitions are in place.
- Repository pattern for reservations allows swapping database implementations.
- Good index strategy reduces query cost at scale.

### Weaknesses
- **No jobs.** The `Jobs/` directory is empty. Nothing is actually queued. Notifications, emails, analytics, and broadcasting are all synchronous.
- **No caching layer.** No `Cache::remember()` in analytics, availability, or restaurant listing. Repeated reads hit the database every time.
- **Haversine in SQL.** `MarketplaceService::nearby()` cannot use spatial indexes — full table scan of branches for every nearby search.
- **Analytics are synchronous.** `AdvancedAnalyticsService::fullDashboard()` runs 8 aggregate queries synchronously in a single request. At scale, this will time out.
- **No read replicas or query separation.** All reads and writes go to the same connection.

---

## 5. Extensibility — 65/100

### Strengths
- Service layer is well-separated from controllers. Adding new business logic means touching only the service.
- Enum-based state machines (OrderStatus, ReservationStatus) make extension clean.
- Repository pattern allows alternative data sources.
- Event system makes it easy to add new listeners without modifying core logic.
- DTOs provide a clean input boundary.

### Weaknesses
- **Only 2 repositories.** Most services query Eloquent directly. Switching from MySQL to a different store would require rewriting services.
- **Only 7 API Resources.** Response shape is not consistently typed — refactoring response structure affects multiple consumers.
- **No API versioning beyond the `/v1/` prefix.** No content negotiation or migration strategy for v2.
- **No feature flag system.** Introducing gradual rollouts or A/B testing requires code changes.

---

## SaaS Readiness Score Breakdown

| Dimension               | Score |
|-------------------------|-------|
| Multi-Tenancy           | 55    |
| Subscription Model      | 30    |
| Billing Integration     | 15    |
| Scalability             | 60    |
| Extensibility           | 65    |
| **Overall Average**     | **41**|

---

## What Must Be Done Before Accepting Paying Customers

1. **Integrate at least one real payment gateway** (Stripe recommended for international, Paymob for Egypt). Without this, you cannot collect subscription fees.
2. **Implement subscription billing cron.** Auto-expire trials, charge on renewal, handle failures.
3. **Enforce plan limits in API endpoints.** Call `enforceLimit()` before creating branches/tables/staff.
4. **Secure the webhook endpoint.** HMAC signature verification is mandatory.
5. **Fix the group booking auth bypass.** Move routes inside auth middleware.
6. **Add authorization policies** to all resource controllers.
7. **Implement tenant scoping middleware** or global scopes to prevent data leakage.
