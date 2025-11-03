# Webhook System Guide - Smartdatalink

## Overview

The webhook system ensures that order status updates from external data websites are properly received and processed. This guide explains how the system works and how to maintain it.

## How It Works

### 1. Order Placement Process

When an order is placed on Smartdatalink:

1. **Order Creation**: Order is created in the database (either `orders` or `agent_orders` table)
2. **External API Call**: If the network requires external API, the order is sent to the data website
3. **Transaction ID Storage**: The external transaction ID (purchase ID from data website) is stored in the `external_transaction_id` column
4. **Status Tracking**: Order status is set to 'pending' or 'processing'

### 2. Webhook Reception Process

When the data website sends a webhook notification:

1. **Webhook Endpoint**: `api/webhook/status_update.php` receives the POST request
2. **Data Validation**: Validates the JSON payload and extracts required fields
3. **Order Lookup**: Searches for the order using the `external_transaction_id`
4. **Status Update**: Updates the order status based on the webhook data
5. **Logging**: Logs all activity for debugging and monitoring

## Database Schema

### Required Tables

#### Order Tables (must have `external_transaction_id` column)
- `orders` - Main orders table
- `agent_orders` - Agent-specific orders
- `processing_databundle_orders` - Processing workflow orders

#### Webhook Logging Tables
- `webhook_logs` - Tracks all webhook calls
- `order_status_history` - Tracks status changes
- `api_polling_queue` - Manages polling status

### Required Columns

Each order table must have:
```sql
external_transaction_id VARCHAR(100) NULL
external_reference VARCHAR(100) NULL
api_response_data TEXT NULL
status_updated_at TIMESTAMP NULL
last_status_check TIMESTAMP NULL
```

## Webhook Payload Format

The webhook endpoint expects JSON data with these fields:

### Required Fields
- `transaction_id` (or `external_transaction_id`, `transactionId`, `reference`)
- `status` - The new status from the data website

### Optional Fields
- `type` - Webhook type (defaults to 'status_update')
- Any additional data from the data website

### Example Payload
```json
{
    "transaction_id": "123456789",
    "status": "delivered",
    "type": "status_update"
}
```

## Status Mapping

External status values are mapped to internal status values:

| External Status | Internal Status |
|----------------|-----------------|
| completed, success, delivered, successful | delivered |
| failed, error, unsuccessful | failed |
| cancelled, canceled | cancelled |
| refunded | refunded |
| pending, processing, in_progress, submitted | processing |

## Webhook Endpoint

**URL**: `https://yourdomain.com/api/webhook/status_update.php`

**Method**: POST

**Content-Type**: application/json

**Authentication**: None (consider adding IP whitelist or API key)

## Monitoring and Debugging

### 1. Webhook Monitor
Access: `admin/webhook_monitor.php`
- Real-time webhook activity
- Statistics and metrics
- Recent webhook logs
- Debug log viewer

### 2. Webhook Test
Access: `admin/test_webhook_system.php`
- Database schema validation
- Recent orders with external transaction IDs
- System status checks
- Test webhook payload examples

### 3. Debug Logs
- **File**: `webhook_debug.log` (in project root)
- **Database**: `webhook_logs` table
- **History**: `order_status_history` table

## Setup Instructions

### 1. Database Setup
Run the schema setup script:
```bash
mysql -u username -p database_name < admin/setup_webhook_schema.sql
```

### 2. Verify Setup
1. Access `admin/test_webhook_system.php`
2. Check that all database schema requirements are met
3. Verify webhook endpoint is accessible

### 3. Test Webhook
Send a test webhook to verify the system works:
```bash
curl -X POST https://yourdomain.com/api/webhook/status_update.php \
  -H "Content-Type: application/json" \
  -d '{"transaction_id":"TEST123","status":"delivered"}'
```

## Troubleshooting

### Common Issues

#### 1. Order Not Found
- **Cause**: External transaction ID not stored or mismatch
- **Solution**: Check that orders are properly storing `external_transaction_id`
- **Debug**: Check webhook logs for lookup attempts

#### 2. Webhook Not Received
- **Cause**: URL not accessible or data website not configured
- **Solution**: Verify webhook URL is accessible and data website is configured
- **Debug**: Check server logs and webhook monitor

#### 3. Status Not Updated
- **Cause**: Database transaction failure or invalid status
- **Solution**: Check database logs and status mapping
- **Debug**: Review webhook debug log and order status history

### Debug Steps

1. **Check Webhook Logs**
   ```sql
   SELECT * FROM webhook_logs ORDER BY created_at DESC LIMIT 10;
   ```

2. **Check Order Status History**
   ```sql
   SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at DESC;
   ```

3. **Check Debug Log File**
   ```bash
   tail -f webhook_debug.log
   ```

4. **Verify External Transaction IDs**
   ```sql
   SELECT id, external_transaction_id, status FROM orders WHERE external_transaction_id IS NOT NULL;
   ```

## Security Considerations

1. **IP Whitelist**: Consider restricting webhook endpoint to data website IPs
2. **API Key**: Add authentication to webhook endpoint
3. **Rate Limiting**: Implement rate limiting to prevent abuse
4. **Input Validation**: Validate all webhook data before processing

## Maintenance

### Regular Tasks

1. **Monitor Webhook Activity**: Check webhook monitor daily
2. **Review Failed Webhooks**: Investigate and fix failed webhook processing
3. **Clean Old Logs**: Archive or clean old webhook logs periodically
4. **Update Status Mapping**: Add new status values as needed

### Performance Optimization

1. **Database Indexes**: Ensure proper indexes on `external_transaction_id` columns
2. **Log Rotation**: Implement log rotation for webhook debug logs
3. **Connection Pooling**: Use connection pooling for high-volume webhooks

## API Integration

### Data Website Configuration

Configure the data website to send webhooks to:
```
https://yourdomain.com/api/webhook/status_update.php
```

### Webhook Payload Requirements

The data website should send:
- `transaction_id`: The purchase ID from the data website
- `status`: The current status of the order
- Any additional relevant data

### Response Format

The webhook endpoint responds with:
```json
{
    "success": true,
    "message": "Status updated successfully",
    "order_id": 123,
    "old_status": "pending",
    "new_status": "delivered",
    "transaction_id": "123456789"
}
```

## Support

For issues with the webhook system:

1. Check the webhook monitor for recent activity
2. Review the debug logs for error messages
3. Verify database schema is correct
4. Test with the webhook test script
5. Contact system administrator if issues persist

---

**Last Updated**: December 2024
**Version**: 1.0
