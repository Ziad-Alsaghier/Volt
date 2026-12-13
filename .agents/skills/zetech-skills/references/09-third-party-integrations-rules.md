# 09 — Third-Party Integrations: Notifications, Payments, Social Auth

Rules for integrating external services with **Laravel 12/13 + Filament v4**: notifications (FCM & Filament Realtime), payment gateways (Stripe, Paymob, PayTabs, Fawry), and Social Auth (Laravel Socialite).

---

## A. Notifications & Push (Filament In-App + Firebase Cloud Messaging)

### 1. In-App Realtime Notifications (Filament + Laravel Reverb / Echo)
- **Native Filament Notifications**: Use Filament's database notification system for administrative and tenant alerts:
  ```php
  use Filament\Notifications\Notification;

  Notification::make()
      ->title('Order Approved')
      ->body("Order #{$order->code} has been approved.")
      ->success()
      ->sendToDatabase($user)
      ->broadcast($user);
  ```
- **Realtime Broadcasting**: Use Laravel Reverb with authenticated private channels (`private-App.Models.User.{id}`).

### 2. Mobile & Web Push (Firebase Cloud Messaging)
- **Credentials Security**: FCM service account credentials live exclusively in `.env` / secret manager. Never commit or expose them in public assets.
- **Backend Service Wrapper**: Wrap `kreait/laravel-firebase` inside a dedicated `PushNotificationService`, called only from queued Jobs or queued Event Listeners.
- **Device Tokens Table**:
  ```text
  device_tokens: (id, user_id, tenant_id, token, platform, last_seen_at, created_at, updated_at)
  ```
- **Asynchronous Chunked Sending**: Bulk push dispatches run in queued Jobs in chunks of <= 500 tokens (FCM multicast limit).
- **Pruning Dead Tokens**: Immediately prune unregistered/invalid tokens returned by FCM.

---

## B. Payment Integrations (Stripe / Paymob / PayTabs / Fawry)

### 1. Core Principle: Zero Raw Card Data
**Card numbers, CVVs, and magnetic track data must NEVER touch your Laravel server.**
Use gateway-hosted checkout sessions or hosted iframes (Stripe Checkout, Paymob Hosted Checkout, PayTabs iFrame) so card data goes directly to the PCI-DSS certified processor. When embedding a hosted payment iframe (e.g. PayTabs), explicitly allow-list the processor's origin in the checkout route's CSP `frame-src` directive while keeping `frame-ancestors 'none'`.

### 2. Backend Security & Webhook Handling
- **Server-Side Price Calculation**: Never trust client-supplied prices. Compute exact integer amounts from database records (in cents/piastres) on the server.
- **Webhooks are the Single Source of Truth**: Never mark orders paid solely from a browser return URL. Verify cryptographic signatures on every webhook:
  ```php
  try {
      $event = \Stripe\Webhook::constructEvent(
          $request->getContent(),
          (string) $request->header('Stripe-Signature'),
          (string) config('services.stripe.webhook_secret')
      );
  } catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
      abort(400, 'Invalid webhook signature');
  }
  ```
- **Idempotency & Replay Protection**: Record processed event IDs in a unique-indexed `processed_webhooks` table before executing side-effects, and wrap state changes in `DB::transaction(..., attempts: 3)`.
- **Integer Currency Units Only**: Store and calculate money in minor integer units (`$10.00` = `1000`). Never use floating-point types for money.

---

## C. Social Auth (Laravel Socialite)

### 1. Backend OAuth Flow
- Use `laravel/socialite` with credentials stored strictly in `.env`. Registered callback URLs must match the environment domain, scheme, and path exactly.
- **Strict Email Verification Check**:
  ```php
  $socialUser = Socialite::driver('google')->user();

  if (! ($socialUser->user['email_verified'] ?? false)) {
      abort(403, 'Email address must be verified by provider.');
  }
  ```
- **Account Linking Discipline**:
  - If an account with that email already exists via password login, do **not** silently auto-login. Require one-time password authentication to link the social identity, preventing account takeover.
  - Store mappings in a dedicated table:
    ```text
    social_identities: (id, user_id, provider_name, provider_id, created_at, updated_at)
    ```

### 2. Filament Integration
- Register explicit redirect/callback routes (`social.redirect`, `social.callback`) and assign default roles inside the same `DB::transaction()` before redirecting to the panel.

---

## D. Third-Party Integration Pre-Launch Checklist

- [ ] All third-party secrets stored exclusively in `.env` / secret manager.
- [ ] Staging and production use isolated sandbox vs live API keys.
- [ ] Every incoming webhook verifies HMAC signatures and rejects payloads older than 5 minutes.
- [ ] Webhook handlers are idempotent (`processed_webhooks` unique key).
- [ ] Payment amounts are computed server-side in integer minor units.
- [ ] Checkout CSP `frame-src` explicitly allow-lists any hosted payment iframe origin.
- [ ] FCM push notifications run in queued jobs in chunks <= 500.
- [ ] Socialite verifies `email_verified` and requires password confirmation before linking existing accounts.
