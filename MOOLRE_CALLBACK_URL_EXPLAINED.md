# How Moolre Knows Your Callback URL - Detailed Explanation

## The Complete Flow

```
┌─────────────────────────────────────────────────────────────────┐
│ STEP 1: Payment Initiation                                      │
│ Your Server → Moolre API                                        │
└─────────────────────────────────────────────────────────────────┘

Your Code (moolre_redirect.php):
┌─────────────────────────────────────────────────────────────┐
│ 1. Builds callback URL:                                      │
│    $callbackUrl = "https://escostores.com/moolre_callback.php"│
│                                                              │
│ 2. Creates payload with callback URL:                        │
│    {                                                         │
│      "amount": "50.00",                                      │
│      "externalref": "TOPUP-12345",                           │
│      "callback": "https://escostores.com/moolre_callback.php"│ ← YOU SEND THIS
│      "redirect": "https://escostores.com/moolre_callback.php"│
│    }                                                         │
│                                                              │
│ 3. POST to Moolre API:                                       │
│    POST https://api.moolre.com/embed/link                    │
│    Headers:                                                  │
│      X-API-USER: your_username                               │
│      X-API-KEY: your_public_key                              │
│    Body: { callback: "https://escostores.com/moolre_callback"│
│            externalref: "TOPUP-12345", ... }                 │
└─────────────────────────────────────────────────────────────┘
                            │
                            │ POST /embed/link
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ Moolre API Server                                            │
│                                                              │
│ Receives request and:                                        │
│ 1. Creates payment link                                      │
│ 2. STORES callback URL in their database:                    │
│                                                              │
│    Moolre Database Entry:                                    │
│    ┌────────────────────────────────────────────────────┐   │
│    │ transaction_id: 31772290                           │   │
│    │ externalref: "TOPUP-12345"                         │   │
│    │ amount: 50.00                                      │   │
│    │ callback_url: "https://escostores.com/moolre_callback"│ ← STORED HERE
│    │ redirect_url: "https://escostores.com/moolre_callback"│
│    │ status: "pending"                                   │   │
│    │ created_at: "2025-01-15 10:00:00"                  │   │
│    └────────────────────────────────────────────────────┘   │
│                                                              │
│ 3. Returns authorization_url to your server                  │
└─────────────────────────────────────────────────────────────┘
                            │
                            │ Response: { authorization_url: "..." }
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ Your Server                                                  │
│ Redirects user to authorization_url                          │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│ STEP 2: User Payment                                          │
│ User → Moolre Payment Page                                    │
└─────────────────────────────────────────────────────────────────┘

User pays on Moolre's page...
└─→ Moolre processes payment
    └─→ Payment successful

┌─────────────────────────────────────────────────────────────────┐
│ STEP 3: Webhook Notification                                  │
│ Moolre Server → Your Callback URL                             │
└─────────────────────────────────────────────────────────────────┘

Moolre's Server Background Process:
┌─────────────────────────────────────────────────────────────┐
│ 1. Payment completes successfully                            │
│                                                              │
│ 2. Moolre looks up transaction:                              │
│    SELECT * FROM transactions                                │
│    WHERE transaction_id = '31772290'                         │
│                                                              │
│ 3. Gets callback_url from database:                          │
│    callback_url = "https://escostores.com/moolre_callback"  │ ← RETRIEVED
│                                                              │
│ 4. Prepares webhook payload:                                 │
│    {                                                         │
│      "status": 1,                                            │
│      "data": {                                               │
│        "txstatus": 1,                                        │
│        "externalref": "TOPUP-12345",                         │
│        "transactionid": "31772290",                          │
│        "value": "49.50",                                     │
│        "secret": "your_webhook_secret"                       │
│      }                                                       │
│    }                                                         │
│                                                              │
│ 5. Sends POST request to stored callback_url:                │
│    POST https://escostores.com/moolre_callback.php           │ ← USES STORED URL
│    Content-Type: application/json                            │
│    Body: { status: 1, data: {...} }                         │
└─────────────────────────────────────────────────────────────┘
                            │
                            │ POST request
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ Your Server (moolre_callback.php)                            │
│                                                              │
│ Receives POST request:                                       │
│ - Verifies webhook secret                                    │
│ - Extracts transaction data                                  │
│ - Finds order by externalref                                 │
│ - Credits user account                                       │
│ - Updates payment status                                     │
└─────────────────────────────────────────────────────────────┘
```

## Key Points

### 1. **You Provide the Callback URL**
   - **When**: During payment link creation (API call to `/embed/link`)
   - **Where**: In the `callback` field of the request payload
   - **Why**: Moolre needs to know where to send payment notifications

### 2. **Moolre Stores It**
   - Moolre saves the callback URL in their database
   - It's linked to your `externalref` (order ID)
   - Stored with the transaction record

### 3. **Moolre Uses It Later**
   - When payment completes, Moolre's server:
     1. Looks up the transaction record
     2. Gets the callback URL from the stored record
     3. Sends a POST request to that URL with payment status

## Code Example

### Your Code (moolre_redirect.php)

```php
// Step 1: Build callback URL dynamically
$callbackBase = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' 
    ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$callbackPath = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$callbackUrl = $callbackBase . ($callbackPath ? $callbackPath : '') . '/moolre_callback.php';
// Result: "https://escostores.com/moolre_callback.php"

// Step 2: Include it in API request
$payload = [
    'type' => 1,
    'amount' => number_format($amountGHS, 2, '.', ''),
    'externalref' => $reference,        // Your order ID
    'callback' => $callbackUrl,          // ← This tells Moolre where to send webhook
    'redirect' => $redirectUrl,          // Where user goes after payment
    'accountnumber' => $moolreConfig['account_number']
];

// Step 3: Send to Moolre
curl_setopt($ch, CURLOPT_URL, 'https://api.moolre.com/embed/link');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload)); // Callback URL included here
```

### What Moolre Does Internally

```
Moolre's Server (conceptual):
┌─────────────────────────────────────────────────────┐
│ function createPaymentLink($payload) {              │
│     // Store transaction in database                │
│     $transaction = [                                │
│         'transaction_id' => generateId(),           │
│         'externalref' => $payload['externalref'],   │
│         'amount' => $payload['amount'],             │
│         'callback_url' => $payload['callback'],     │ ← STORED HERE
│         'status' => 'pending'                       │
│     ];                                              │
│     saveToDatabase($transaction);                   │
│                                                     │
│     // Return payment link                          │
│     return authorization_url;                       │
│ }                                                   │
│                                                     │
│ function processPayment($transactionId) {           │
│     // Payment completed                           │
│     $transaction = getFromDatabase($transactionId); │
│     $callbackUrl = $transaction['callback_url'];    │ ← RETRIEVED HERE
│                                                     │
│     // Send webhook                                 │
│     sendPOST($callbackUrl, paymentData);            │ ← USED HERE
│ }                                                   │
└─────────────────────────────────────────────────────┘
```

## Why This Design?

1. **Flexibility**: Each payment can have a different callback URL if needed
2. **Reliability**: Callback URL is stored at transaction creation time
3. **Security**: You can verify webhooks using the secret field
4. **Decoupling**: Your server doesn't need to be accessible when creating the link, only when payment completes

## Alternative: Global Webhook URL

Some payment providers (like Stripe) allow you to set a **global webhook URL** in your account settings. Moolre works differently:
- **Per-transaction callback**: Each payment link can specify its own callback URL
- **More flexible**: Different endpoints for different payment types
- **More explicit**: You control exactly where each webhook goes

## Summary

**Question**: How does Moolre know your callback URL?

**Answer**: 
1. ✅ **You tell them** when creating the payment link (via API)
2. ✅ **They store it** in their database with your transaction
3. ✅ **They retrieve it** when payment completes
4. ✅ **They POST to it** with payment status

It's a **request-response-store-use** pattern:
- **Request**: You send callback URL in API call
- **Store**: Moolre saves it with transaction
- **Use**: Moolre uses it later to notify you

The callback URL is **part of the payment link creation request**, not something Moolre guesses or finds on their own!

