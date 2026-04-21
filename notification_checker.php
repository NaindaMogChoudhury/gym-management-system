<?php
/**
 * CLI Script for Checking Membership Expiry
 * Run this via Windows Task Scheduler or cron
 * 
 * Windows Task Scheduler Command:
 * C:\xampp\php\php.exe "C:\xampp\htdocs\gym_management\notification_checker.php"
 * 
 * Schedule: Run daily at 9:00 AM
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

// Include database config (but skip session start for CLI)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gym_management');
define('NOTIFICATION_THRESHOLD', 7);

echo "=== Gym Membership Notification Checker ===\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Connect to database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    echo "✓ Database connected\n";
    
    // Update expired memberships
    $today = date('Y-m-d');
    $updateSql = "UPDATE members SET status = 'expired' WHERE membership_end < ? AND status = 'active'";
    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $expiredCount = $stmt->affected_rows;
    echo "✓ Updated $expiredCount expired membership(s)\n";
    $stmt->close();
    
    // Find members with expiring memberships
    $threshold = NOTIFICATION_THRESHOLD;
    $sql = "SELECT m.id, m.full_name, m.email, m.membership_end, 
            DATEDIFF(m.membership_end, ?) as days_remaining
            FROM members m
            WHERE m.membership_end <= DATE_ADD(?, INTERVAL ? DAY) 
            AND m.membership_end >= ?
            AND m.status = 'active'
            ORDER BY m.membership_end ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssis", $today, $today, $threshold, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $expiringMembers = [];
    while ($row = $result->fetch_assoc()) {
        $expiringMembers[] = $row;
    }
    $stmt->close();
    
    echo "\n=== Expiring Memberships (next $threshold days) ===\n";
    
    if (count($expiringMembers) === 0) {
        echo "No memberships expiring soon.\n";
    } else {
        foreach ($expiringMembers as $member) {
            echo sprintf(
                "- %s (%s) expires in %d day(s) on %s\n",
                $member['full_name'],
                $member['email'] ?: 'No email',
                $member['days_remaining'],
                $member['membership_end']
            );
        }
    }
    
    // Find already expired members
    $expiredSql = "SELECT id, full_name, email, membership_end 
                   FROM members 
                   WHERE status = 'expired' 
                   ORDER BY membership_end DESC 
                   LIMIT 10";
    $expiredResult = $conn->query($expiredSql);
    
    echo "\n=== Recently Expired Memberships ===\n";
    
    if ($expiredResult->num_rows === 0) {
        echo "No expired memberships.\n";
    } else {
        while ($row = $expiredResult->fetch_assoc()) {
            echo sprintf(
                "- %s (%s) expired on %s\n",
                $row['full_name'],
                $row['email'] ?: 'No email',
                $row['membership_end']
            );
        }
    }
    
    // Summary
    echo "\n=== Summary ===\n";
    echo "Expiring soon: " . count($expiringMembers) . "\n";
    echo "Already expired: " . $expiredCount . "\n";
    
    // Optional: Send email notifications (requires mail server configuration)
    if (count($expiringMembers) > 0) {
        echo "\n⚠ Action required: " . count($expiringMembers) . " membership(s) expiring soon!\n";
        
        // Uncomment and configure if you want to send emails
        /*
        foreach ($expiringMembers as $member) {
            if (!empty($member['email'])) {
                $to = $member['email'];
                $subject = "Gym Membership Expiring Soon";
                $message = "Dear {$member['full_name']},\n\n";
                $message .= "Your gym membership will expire on {$member['membership_end']}.\n";
                $message .= "Please renew your membership to continue enjoying our services.\n\n";
                $message .= "Thank you!";
                $headers = "From: gym@example.com";
                
                if (mail($to, $subject, $message, $headers)) {
                    echo "✓ Email sent to {$member['full_name']}\n";
                }
            }
        }
        */
    }
    
    $conn->close();
    echo "\n✓ Completed at: " . date('Y-m-d H:i:s') . "\n";
    echo "==========================================\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
?>
