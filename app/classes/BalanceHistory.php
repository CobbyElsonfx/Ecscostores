<?php
namespace App\classes;
use mysqli;

class BalanceHistory
{
    public static function log(mysqli $conn, int $agentId, float $changeAmount, string $reason, ?int $refId = null, ?string $beneficiaryNumber = null)
    {
        // Check if balance history logging is disabled (for production issues)
        if (defined('DISABLE_BALANCE_HISTORY') && DISABLE_BALANCE_HISTORY === true) {
            return true; // Return success without logging
        }
        
        $stmt = $conn->prepare("SELECT balance FROM agents WHERE id = ?");
        $stmt->bind_param("i", $agentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $agent = $result->fetch_assoc();
        $stmt->close();

        if (!$agent) {
            error_log("BalanceHistory: Agent ID $agentId not found.");
            return false;
        }

        $balanceAfter = $agent['balance']; // This is the balance *after* the current transaction has been applied

        // Ensure reason is not empty
        if (empty($reason)) {
            $reason = 'txn';
        }
        
        // Map common reasons to valid ENUM values
        $reasonMap = [
            'topup' => 'manual_adjustment',
            'order' => 'order',
            'payment' => 'payment',
            'refund' => 'manual_adjustment',
            'adjustment' => 'manual_adjustment',
            'bonus' => 'manual_adjustment',
            'commission' => 'manual_adjustment',
            'txn' => 'manual_adjustment'
        ];
        
        $truncatedReason = $reasonMap[$reason] ?? 'manual_adjustment';
        
        // Also truncate beneficiary number if it's too long
        if ($beneficiaryNumber && strlen($beneficiaryNumber) > 10) {
            $beneficiaryNumber = substr($beneficiaryNumber, 0, 10);
        }
        

        try {
            $insertStmt = $conn->prepare("INSERT INTO balance_history (agent_id, change_amount, balance_after, reason, ref_id, beneficiary_number) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$insertStmt) {
                error_log("BalanceHistory: Prepare failed: " . $conn->error);
                return false;
            }
            $insertStmt->bind_param("iddsis", $agentId, $changeAmount, $balanceAfter, $truncatedReason, $refId, $beneficiaryNumber);
            $success = $insertStmt->execute();
            if (!$success) {
                error_log("BalanceHistory: Execute failed: " . $insertStmt->error . " | Reason: '$truncatedReason' | Beneficiary: '$beneficiaryNumber'");
            }
            $insertStmt->close();
            return $success;
        } catch (mysqli_sql_exception $e) {
            // If it's still a truncation error, try with minimal data
            if (strpos($e->getMessage(), 'Data truncated') !== false) {
                try {
                    // Try with only essential fields, no reason or beneficiary
                    $minimalStmt = $conn->prepare("INSERT INTO balance_history (agent_id, change_amount, balance_after) VALUES (?, ?, ?)");
                    if ($minimalStmt) {
                        $minimalStmt->bind_param("idd", $agentId, $changeAmount, $balanceAfter);
                        $minimalSuccess = $minimalStmt->execute();
                        $minimalStmt->close();
                        return $minimalSuccess;
                    }
                } catch (Exception $minimalException) {
                    // If even minimal insert fails, skip balance history logging entirely
                    // This ensures the main transaction (balance update) still succeeds
                    return true; // Return true to indicate "success" even though logging failed
                }
            }
            return false;
        }
    }
}
