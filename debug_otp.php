<?php
// debug_otp.php - Debug script for OTP verification issues (Root version)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>OTP Debug Information</h2>";
echo "<pre>";

try {
    // Test database connection
    echo "1. Testing database connection...\n";
    require_once __DIR__ . '/includes/db_connect.php';
    
    if (isset($conn) && !$conn->connect_error) {
        echo "✅ Database connection successful\n";
        echo "   Database: " . $conn->get_server_info() . "\n\n";
    } else {
        echo "❌ Database connection failed\n";
        if (isset($conn)) {
            echo "   Error: " . $conn->connect_error . "\n";
        }
        exit();
    }
    
    // Test required tables
    echo "2. Checking required tables...\n";
    $required_tables = ['otps', 'otp_rate_limits', 'security_logs', 'ip_blocks', 'users', 'user_logs'];
    
    foreach ($required_tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "✅ Table '$table' exists\n";
            
            // Check table structure for critical tables
            if ($table === 'otp_rate_limits') {
                $structure = $conn->query("DESCRIBE $table");
                echo "   Structure:\n";
                while ($row = $structure->fetch_assoc()) {
                    echo "     - {$row['Field']}: {$row['Type']}\n";
                }
            }
        } else {
            echo "❌ Table '$table' missing\n";
        }
    }
    echo "\n";
    
    // Test required files
    echo "3. Checking required files...\n";
    $required_files = [
        'otp_service.php' => __DIR__ . '/includes/otp_service.php',
        'security_functions.php' => __DIR__ . '/includes/security_functions.php',
        'enhanced_otp_security_updated.php' => __DIR__ . '/includes/enhanced_otp_security_updated.php'
    ];
    
    foreach ($required_files as $name => $path) {
        if (file_exists($path)) {
            echo "✅ File '$name' exists\n";
            
            // Check for syntax errors
            $output = [];
            $return_var = 0;
            exec("php -l \"$path\" 2>&1", $output, $return_var);
            
            if ($return_var === 0) {
                echo "   ✅ Syntax OK\n";
            } else {
                echo "   ❌ Syntax Error: " . implode("\n", $output) . "\n";
            }
        } else {
            echo "❌ File '$name' missing at: $path\n";
        }
    }
    echo "\n";
    
    // Test security functions
    echo "4. Testing security functions...\n";
    try {
        require_once __DIR__ . '/includes/enhanced_otp_security_updated.php';
        
        // Test with a safe IP
        $test_ip = '127.0.0.1';
        echo "Testing with IP: $test_ip\n";
        
        $security_result = enhancedOTPSecurityCheck($conn);
        if ($security_result['success']) {
            echo "✅ Security check passed\n";
        } else {
            echo "❌ Security check failed: " . $security_result['message'] . "\n";
        }
        
    } catch (Exception $e) {
        echo "❌ Security function error: " . $e->getMessage() . "\n";
    }
    echo "\n";
    
    // Test OTP functions
    echo "5. Testing OTP functions...\n";
    try {
        require_once __DIR__ . '/includes/otp_service.php';
        
        // Test OTP generation
        $test_otp = generateOTP();
        echo "✅ OTP generation works: $test_otp\n";
        
        // Test OTP hashing
        $test_email = 'test@example.com';
        $hashed = hashOTP($test_otp, $test_email);
        echo "✅ OTP hashing works\n";
        
    } catch (Exception $e) {
        echo "❌ OTP function error: " . $e->getMessage() . "\n";
    }
    echo "\n";
    
    // Check session status
    echo "6. Session information...\n";
    session_start();
    echo "Session ID: " . session_id() . "\n";
    echo "Session status: " . session_status() . "\n";
    
    if (isset($_SESSION['otp_pending'])) {
        echo "OTP pending: " . ($_SESSION['otp_pending'] ? 'Yes' : 'No') . "\n";
        echo "OTP email: " . ($_SESSION['otp_email'] ?? 'Not set') . "\n";
        echo "OTP time: " . ($_SESSION['otp_time'] ?? 'Not set') . "\n";
    } else {
        echo "No OTP session data found\n";
    }
    echo "\n";
    
    echo "7. Server information...\n";
    echo "PHP Version: " . phpversion() . "\n";
    echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "\n";
    echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "\n";
    echo "Script Path: " . __FILE__ . "\n";
    
} catch (Exception $e) {
    echo "❌ Fatal Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>";
?>

<style>
body { font-family: monospace; margin: 20px; }
pre { background: #f5f5f5; padding: 15px; border-radius: 5px; }
h2 { color: #333; }
</style>
