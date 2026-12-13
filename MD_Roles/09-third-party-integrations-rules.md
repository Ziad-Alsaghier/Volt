# 09 — Third-Party Integrations: Notifications, Payments, Social Auth

Rules for integrating external services with **Laravel 12 + Filament v3**: notifications (FCM & Filament Realtime), payment gateways (Stripe, Paymob, PayTabs), and Social Auth (Laravel Socialite).

---

## A. Notifications & Push (Filament In-App + Firebase Cloud Messaging)

### 1. In-App Realtime Notifications (Filament + Laravel Reverb / Echo)
- **Native Filament Notifications**: Use Filament's database notification system for real-time administrative and tenant alerts:
  ```php
  use Filament\Notifications\Notification;

  Notification::make()
      ->title('Order Approved')
      ->body("Order #{$order->code} has been approved.")
      ->success()
      ->sendToDatabase($user)
      ->broadcast($user);
  ```
- **Realtime Broadcasting**: Use Laravel Reverb (first-party WebSocket server) with authenticated private channels (`private-App.Models.User.{id}`).

### 2. Mobile & Web Push (Firebase Cloud Messaging)
- **Credentials Security**: FCM service account credentials live exclusively in `.env` / server secrets. Never expose them to public assets.
- **Backend Service Wrapper**: A dedicated `PushNotificationService` wraps the Firebase Admin SDK (`kreait/laravel-firebase`). It is called exclusively from queued Jobs or Domain Observers.
- **Device Tokens Table**:
  Store tokens in a dedicated table:
  ```
  device_tokens: (id, user_id, tenant_id, token, platform, last_seen_at, created_at, updated_at)
  ```
- **Asynchronous Chunked Sending**: Bulk push dispatches must run inside a Queued Job in chunks of max 500 tokens (FCM multicast limit), never blocking the HTTP request cycle.
- **Pruning Dead Tokens**: Prune invalid/unregistered tokens returned by FCM immediately during response handling to keep the table clean.

---

## B. Payment Integrations (Stripe / Paymob / PayTabs / Fawry)

### 1. Core Principle: Zero Raw Card Data
**Card numbers, CVVs, and magnetic track data must NEVER touch your Laravel application server.**
Use gateway-hosted checkout sessions or client-side hosted tokens (Stripe Checkout, Paymob Hosted Checkout, PayTabs iFrame) so raw card details are submitted directly to the PCI-DSS certified processor. Your backend only receives a verified payment token or webhook event.

### 2. Backend Security & Webhook Handling
- **Server-Side Intent & Price Calculation**:
  The client/frontend never dictates the transaction price. The backend computes the exact integer amount from database records (in cents/piastres) and issues a session/intent token.
- **Webhooks are the Single Source of Truth**:
  Never rely on client-side redirects to mark orders as paid. Webhook events confirm payment state:
  ```php
  // Verify Webhook Signature (e.g. Stripe)
  try {
      $event = \Stripe\Webhook::constructEvent(
          $request->getContent(),
          $request->header('Stripe-Signature'),
          config('services.stripe.webhook_secret')
      );
  } catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
      abort(400, 'Invalid webhook signature');
  }
  ```
- **Idempotency & Replay Protection**:
  Check whether the webhook event ID has already been recorded in a `processed_webhooks` table before executing side-effects. Wrap order state transitions in `DB::transaction()`.
- **Integer Amounts Only**: Always store and compute currencies in the smallest divisible unit (e.g. integer cents/piastres: `$10.00` = `1000`). Never store currency as floating-point numbers.

---

## C. Social Auth (Laravel Socialite)

### 1. Backend OAuth Flow
- Use `laravel/socialite` for OAuth authentication (Google, Microsoft, GitHub, Apple).
- Store provider client credentials strictly in `.env`. Registered callback URLs must match the configured environment domains down to the exact scheme and trailing slash.
- **Strict Email Verification Check**:
  Before linking or authenticating a user via OAuth, verify that the provider marks the email as verified:
  ```php
  $socialUser = Socialite::driver('google')->user();

  if (! ($socialUser->user['email_verified'] ?? false)) {
      abort(403, 'Email address must be verified by provider.');
  }
  ```
- **Account Linking Discipline**:
  - If a user with that email already exists (registered via password), do not silently auto-login. Require the user to authenticate once with their password to link their social identity, preventing account takeover attacks.
  - Store identity mappings in a dedicated table:
    ```
    social_identities: (id, user_id, provider_name, provider_id, created_at, updated_at)
    ```

### 2. Filament Integration
- Integrate social login into Filament panels using native redirect routes:
  ```php
  Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
  Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
  ```
- After successful social authentication, assign default roles within the same database transaction before redirecting to the panel dashboard.

---

## D. Third-Party Integration Pre-Launch Checklist

- [ ] All third-party secrets stored exclusively in `.env` / secret manager.
- [ ] Staging and production use strictly isolated sandbox vs live API keys.
- [ ] Every incoming webhook verifies cryptographic signatures (HMAC) and rejects payloads older than 5 minutes.
- [ ] Webhook handlers are idempotent (duplicate events cause zero side-effects).
- [ ] Payment amounts are calculated server-side in integer currency units.
- [ ] FCM push notifications execute via background queued jobs in chunks <= 500.
- [ ] Socialite checks `email_verified` before account linking and assigns roles inside a transaction.
- [ ] Sensitive tokens, card data, and secrets are masked in error logs and tracking tools.
