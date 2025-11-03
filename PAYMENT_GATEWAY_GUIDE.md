# Payment Gateway Switching Guide

## Overview

This system allows administrators to switch between **Paystack** and **Moolre** payment gateways from the admin panel. All user payments will automatically route through the selected gateway.

## Supported Payment Gateways

### 1. Paystack
- **Type**: Card payments
- **Supported**: Credit/Debit cards
- **Currency**: GHS (Ghanaian Cedi)
- **Documentation**: https://paystack.com/docs

### 2. Moolre
- **Type**: Mobile Money payments
- **Supported**: MTN, Vodafone, AirtelTigo
- **Currency**: GHS (Ghanaian Cedi)
- **Documentation**: https://docs.moolre.com

## Configuration

### Accessing Payment Settings

1. Log in to the **Admin Panel**
2. Navigate to **Payment Settings** in the sidebar
3. You will see the **Payment Configuration** page

### Configuring Paystack

1. **Paystack Public Key**: Your Paystack public key (starts with `pk_`)
2. **Paystack Secret Key**: Your Paystack secret key (starts with `sk_`)
3. **Paystack Base URL**: Default is `https://api.paystack.co`

**Where to get Paystack keys:**
- Log in to your [Paystack Dashboard](https://dashboard.paystack.com)
- Go to Settings → API Keys & Webhooks
- Copy your Public and Secret keys

### Configuring Moolre

1. **Moolre Username**: Your Moolre account username
2. **Moolre Account Number**: Your wallet account number (e.g., `100000100002`)
3. **Moolre Public Key**: Your public API key (recommended for payments)
4. **Moolre Private Key**: Your private API key (keep secure)
5. **Moolre Base URL**: Default is `https://api.moolre.com`

**Where to get Moolre credentials:**
- Log in to your [Moolre Dashboard](https://moolre.com)
- Go to Account Settings → API Settings
- Generate or copy your API keys

### Selecting Active Gateway

1. In the **Payment Configuration** page, locate the **Active Payment Gateway** section at the top
2. Choose between:
   - **Paystack**: For card payments
   - **Moolre**: For mobile money payments
3. Click **Save Configuration** at the bottom

⚠️ **Important**: Ensure the selected gateway's credentials are properly configured before switching.

## How It Works

### Payment Flow

1. **User initiates payment** (topup, subscription, service purchase, etc.)
2. **System checks active gateway** from database configuration
3. **Routes to appropriate gateway**:
   - If Paystack → Redirects to Paystack payment page
   - If Moolre → Shows mobile money payment interface
4. **User completes payment**
5. **System receives callback/webhook**
6. **Order/Balance updated automatically**

### For Moolre Payments

Moolre uses a multi-step process:

1. **Initiation**: Payment request is sent
2. **OTP Verification** (if required): User enters OTP code sent to their phone
3. **Approval**: User approves payment on their phone
4. **Completion**: Payment is processed and confirmed

**Network Detection**: The system automatically detects the mobile network (MTN, Vodafone, AirtelTigo) based on the phone number prefix.

## Webhook Configuration

### Moolre Webhook

To receive automatic payment notifications from Moolre:

1. In your **Moolre Dashboard**, go to **Webhook Settings**
2. Set the callback URL to:
   ```
   https://yourdomain.com/api/webhook/moolre_payment.php
   ```
3. Save the webhook URL

### Paystack Webhook

For Paystack webhooks:

1. In your **Paystack Dashboard**, go to **Settings → Webhooks**
2. The webhook URL is already configured at:
   ```
   https://yourdomain.com/api/webhook/paystack.php
   ```

## Testing the Integration

### Testing Paystack

1. Switch to Paystack gateway in admin panel
2. Try making a test payment using Paystack test cards:
   - **Success**: `4084084084084081` (any CVV, future expiry)
   - **Decline**: `5061460410120223481` (any CVV, future expiry)

### Testing Moolre

1. Switch to Moolre gateway in admin panel
2. Try making a test payment with a valid mobile money number
3. Check the payment flow:
   - OTP verification (if required)
   - Payment prompt on phone
   - Callback processing

## Payment Types Supported

The gateway switching works for all payment types:

- ✅ Account Top-ups
- ✅ Data Bundle Purchases
- ✅ Subscription Payments
- ✅ Service Orders
- ✅ AFA Registration Fees
- ✅ WAEC Pin Purchases
- ✅ DSTV Subscriptions

## Troubleshooting

### Payments Not Processing

1. **Check gateway configuration**:
   - Verify all credentials are correct
   - Test API connection
   
2. **Check logs**:
   - Location: `logs/error.log`
   - Look for Moolre/Paystack errors

3. **Verify webhooks**:
   - Ensure webhook URLs are accessible
   - Check if webhooks are being received

### Moolre-Specific Issues

**"OTP required" message appears**:
- This is normal for first-time customers
- User should check their phone for OTP SMS
- Enter the 6-digit code to proceed

**Payment pending indefinitely**:
- User may not have approved on their phone
- Check balance on mobile money account
- Check Moolre transaction status manually

**Network detection wrong**:
- Verify phone number format: `0XXXXXXXXX` or `+233XXXXXXXXX`
- System auto-detects: MTN (024, 054, 055, 059), Vodafone (020, 050), AT (027, 057, 026, 056)

### Paystack-Specific Issues

**Transaction verification failed**:
- Check Paystack secret key is correct
- Verify Paystack account is active
- Check if payment was actually completed

## Security Notes

1. **Keep API keys secure**: Never share your secret/private keys
2. **Use HTTPS**: Ensure your site uses SSL certificate
3. **Webhook security**: Moolre webhooks can include a secret for verification
4. **Test mode**: Use test keys during development
5. **Production keys**: Switch to live keys only when ready for production

## API Key Hierarchy

### Moolre
- **Public Key**: Used for payment initiation (recommended, safer)
- **Private Key**: Used for sensitive operations (keep very secure)
- **Both keys work** for payments, but public key is preferred

### Paystack
- **Public Key**: Used on frontend (Paystack.js)
- **Secret Key**: Used for server-side verification (never expose)

## Database Configuration

Gateway settings are stored in the `payment_config` table:

```sql
config_key: 'active_gateway'
config_value: 'paystack' or 'moolre'
```

All payment credentials are also stored in this table for easy management.

## Files Overview

### Core Files
- `payment_redirect.php` - Main payment router
- `paystack_redirect.php` - Paystack payment handler
- `moolre_redirect.php` - Moolre payment interface
- `paystack_callback.php` - Paystack callback handler
- `moolre_callback.php` - Moolre callback handler

### API Files
- `api/moolre_payment.php` - Moolre payment API endpoint
- `api/webhook/paystack.php` - Paystack webhook handler
- `api/webhook/moolre_payment.php` - Moolre webhook handler

### Classes
- `app/classes/MoolrePaymentService.php` - Moolre integration class
- `app/classes/PaymentConfig.php` - Payment configuration helper

### Configuration
- `config_paystack.php` - Paystack configuration loader
- `config_moolre.php` - Moolre configuration loader

## Support

For issues with:
- **Paystack**: support@paystack.com
- **Moolre**: Contact Moolre support
- **System**: Check your error logs or contact your developer

## Version History

- **v1.0.0** (2024) - Initial implementation with Paystack and Moolre support

---

**Note**: Always test payment gateway changes in a development environment before deploying to production.

