# Dev Rules — Laravel + Filament (Enterprise Architecture & Security)

A role-based, enterprise-grade rulebook for full-stack architecture on **Laravel 12 + Filament v3 + Livewire 3 + Blade**, covering clean architecture, database optimization, rigorous application-level security (SQL injection, N+1 queries, DDoS, Phishing/Credential harvesting defenses), WCAG 2.1 AA accessibility, and zero-trust delivery standards.

Drop this folder into any repo (e.g. `docs/rules/` or feed each file to an AI coding assistant as non-negotiable project rules).

## Files in this set

| # | File | Covers |
|---|------|--------|
| 01 | `01-architecture-design-patterns.md` | DDD-lite layout, Multi-Panel Filament structure, Repository-Service, GoF patterns, Action/Query separation, module boundaries |
| 02 | `02-laravel-backend-rules.md` | Laravel 12 & PHP 8.3+ conventions, strict Eloquent guards, mass assignment, N+1 query elimination, Enums, Transactions, Queues |
| 03 | `03-filament-livewire-rules.md` | Filament v3 Multi-Panel architecture, Resources, Pages, Tables, Infolists, Forms, Actions, Livewire 3, Alpine.js, table eager loading, performance |
| 04 | `04-api-integration-rules.md` | Hardened REST API contracts, Sanctum Bearer token expiration & granular abilities, tiered rate-limiting, HMAC webhook validation, RFC 7807 |
| 05 | `05-database-multitenancy-rules.md` | Schema design, composite indexing, multi-tenant isolation, statement timeouts, immutable audit logging, backup verification |
| 06 | `06-ui-blade-accessibility-rules.md` | Tailwind CSS-first, reusable Blade primitives, Alpine.js, WCAG 2.1 AA Accessibility (ARIA, keyboard navigation, screen readers), RTL/bilingual |
| 07 | `07-testing-quality-rules.md` | Pest v3 / PHPUnit, Filament test helpers, Livewire component tests, N+1 query budget assertions, tenant isolation gates, CI quality gates |
| 08 | `08-security-full-rules.md` | Comprehensive OWASP Top 10 + Laravel hardening: SQL injection prevention, application-level DDoS suite, Phishing/Fesher defense, WebAuthn/TOTP, CSP, Open-Redirect guards, Turnstile |
| 09 | `09-third-party-integrations-rules.md` | FCM push via Filament notifications, secure payment gateways (hosted checkouts, webhook HMAC, idempotency), Socialite OAuth with verified linking |

## Core Principles

1. **Pure Laravel & Filament Ecosystem**: All client-side React/SPA complexity is eliminated in favor of Filament v3 Multi-Panel architecture and server-driven Livewire 3 + Alpine.js + Blade.
2. **Zero-Trust Application-Level Security**: Defenses against SQL injection, DDoS exhaustion, and Phishing/credential attacks are embedded directly into Laravel middleware, service providers, rate limiters, and cryptographic authentication.
3. **Zero Tolerated N+1 Queries**: Eager loading is enforced at boot time (`Model::preventLazyLoading(!app()->isProduction())`) and checked via automated query-budget tests.
4. **Accessibility (a11y) & Performance by Default**: Strict adherence to WCAG 2.1 AA compliance across all Filament panels and public Blade views, combined with aggressive caching and database indexing.
5. **Rules are Additive & Non-Negotiable**: A rule in `08-security-full-rules.md` overrides any convenience shortcut implied elsewhere. Code review blocks merge on any violation.
