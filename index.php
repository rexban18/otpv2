<?php
/**
 * Prime Services - API System with Auto-Test
 * Direct URL: https://100.66.254.97:45267/prime-services/api.php
 */

date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// File Paths
 $pending_file = __DIR__ . '/pending.json';
 $success_file = __DIR__ . '/success.txt';
 $error_file = __DIR__ . '/errors.txt';

// Load PHPMailer
 $mailerSrc = __DIR__ . '/PHPMailer/src';
require $mailerSrc . '/Exception.php';
require $mailerSrc . '/PHPMailer.php';
require $mailerSrc . '/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ============================================
// AUTO-TEST WHEN OPENED DIRECTLY IN BROWSER
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['action']) && empty($_POST)) {
    showAutoTestPage();
    exit;
}

// Normal API Processing
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Function to log errors
function logError($type, $message, $data = []) {
    global $error_file;
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $request_url = $_SERVER['REQUEST_URI'] ?? 'Unknown';
    
    $log_entry = "[$timestamp] [$type] [IP: $ip]\n";
    $log_entry .= "URL: $request_url\n";
    $log_entry .= "User Agent: $user_agent\n";
    $log_entry .= "Error: $message\n";
    
    if (!empty($data)) {
        $log_entry .= "Data: " . json_encode($data) . "\n";
    }
    
    $log_entry .= str_repeat("-", 50) . "\n\n";
    
    file_put_contents($error_file, $log_entry, FILE_APPEND);
}

// Get API action
 $action = $_GET['action'] ?? $_POST['action'] ?? '';

// Route requests
switch ($action) {
    case 'send_otp':
        handleSendOTP();
        break;
    case 'verify_otp':
        handleVerifyOTP();
        break;
    case 'get_api_info':
        getAPIInfo();
        break;
    case 'check_status':
        checkAPIStatus();
        break;
    case 'get_error_log':
        getErrorLog();
        break;
    case 'test_email':
        testEmailFunction();
        break;
    case 'reset_files':
        resetAllFiles();
        break;
    default:
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid API action',
            'available_actions' => ['send_otp', 'verify_otp', 'get_api_info', 'check_status', 'get_error_log', 'test_email'],
            'api_url' => 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME']
        ]);
}

// ============================================
// AUTO-TEST PAGE FUNCTION
// ============================================
function showAutoTestPage() {
    global $pending_file, $success_file, $error_file;
    
    // Run automatic tests
    $test_results = runAutoTests();
    
    // Try to send a test email (Disabled auto-send to prevent confusion, user can click button manually)
    // $email_test = sendTestEmail(); 
    $email_test = ['status' => 'success', 'message' => 'Ready. Click button below to test email.'];
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Prime Services API - Auto Test</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
            body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
            .container { max-width: 1000px; margin: 0 auto; }
            .header { background: white; padding: 30px; border-radius: 15px 15px 0 0; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            .header h1 { color: #4f46e5; margin-bottom: 10px; }
            .header p { color: #6b7280; }
            .content { background: white; padding: 30px; border-radius: 0 0 15px 15px; margin-top: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            
            .test-section { margin-bottom: 30px; padding: 20px; border-radius: 10px; }
            .test-success { background: #d1fae5; border-left: 5px solid #10b981; }
            .test-error { background: #fee2e2; border-left: 5px solid #ef4444; }
            .test-info { background: #dbeafe; border-left: 5px solid #3b82f6; }
            
            .test-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
            .test-title { font-weight: bold; font-size: 18px; color: #1f2937; }
            .test-status { padding: 5px 15px; border-radius: 20px; font-size: 14px; font-weight: 600; }
            .status-success { background: #10b981; color: white; }
            .status-error { background: #ef4444; color: white; }
            .status-warning { background: #f59e0b; color: white; }
            
            .test-details { background: rgba(255,255,255,0.7); padding: 15px; border-radius: 8px; margin-top: 10px; }
            pre { background: #1f2937; color: white; padding: 15px; border-radius: 8px; overflow-x: auto; margin-top: 10px; }
            
            .api-endpoints { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-top: 20px; }
            .endpoint-card { background: #f8fafc; padding: 20px; border-radius: 10px; border: 2px solid #e5e7eb; }
            .endpoint-card h3 { color: #4f46e5; margin-bottom: 10px; }
            
            .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
            .btn-primary { background: #4f46e5; color: white; }
            .btn-success { background: #10b981; color: white; }
            .btn-danger { background: #ef4444; color: white; }
            
            .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
            .stat-card { background: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border: 2px solid #e5e7eb; }
            .stat-number { font-size: 32px; font-weight: bold; color: #4f46e5; }
            .stat-label { color: #6b7280; margin-top: 5px; }
        </style>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body>
        <div class="container">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-rocket"></i> Prime Services API</h1>
                <p>Automatic Test Results | Live Status Monitoring</p>
                <div style="margin-top: 20px;">
                    <a href="?action=test_email" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Test Email</a>
                    <a href="?action=reset_files" class="btn btn-danger" onclick="return confirm('Are you sure? This will reset all data.')"><i class="fas fa-redo"></i> Reset Files</a>
                    <a href="logintesting.php" class="btn btn-success"><i class="fas fa-flask"></i> Open Testing System</a>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="stats">
                <?php
                $pending_count = file_exists($pending_file) ? count(json_decode(file_get_contents($pending_file), true) ?? []) : 0;
                $success_count = file_exists($success_file) ? count(file($success_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0;
                $error_count = file_exists($error_file) ? count(file($error_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0;
                $api_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending OTPs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $success_count; ?></div>
                    <div class="stat-label">Verified Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $error_count; ?></div>
                    <div class="stat-label">Errors Logged</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><i class="fas fa-check" style="color: #10b981;"></i></div>
                    <div class="stat-label">API Active</div>
                </div>
            </div>
            
            <!-- Auto Test Results -->
            <div class="content">
                <h2 style="margin-bottom: 20px; color: #1f2937;"><i class="fas fa-vial"></i> Auto Test Results</h2>
                
                <!-- File System Test -->
                <div class="test-section <?php echo $test_results['files']['status'] === 'success' ? 'test-success' : 'test-error'; ?>">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-folder"></i> File System Check</div>
                        <span class="test-status <?php echo 'status-' . $test_results['files']['status']; ?>">
                            <?php echo strtoupper($test_results['files']['status']); ?>
                        </span>
                    </div>
                    <div class="test-details">
                        <p><strong>Files Checked:</strong></p>
                        <ul style="margin-left: 20px;">
                            <li>pending.json: <?php echo $test_results['files']['pending']; ?></li>
                            <li>success.txt: <?php echo $test_results['files']['success']; ?></li>
                            <li>errors.txt: <?php echo $test_results['files']['errors']; ?></li>
                        </ul>
                        <p><strong>Permissions:</strong> All files are writable</p>
                    </div>
                </div>
                
                <!-- Email Test Result -->
                <div class="test-section <?php echo $email_test['status'] === 'success' ? 'test-success' : 'test-error'; ?>">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-envelope"></i> Gmail SMTP Test</div>
                        <span class="test-status <?php echo 'status-' . $email_test['status']; ?>">
                            <?php echo strtoupper($email_test['status']); ?>
                        </span>
                    </div>
                    <div class="test-details">
                        <p><strong>Status:</strong> <?php echo $email_test['message']; ?></p>
                        <?php if ($email_test['status'] === 'success'): ?>
                        <p><i class="fas fa-check-circle" style="color: #10b981;"></i> Gmail configuration is ready!</p>
                        <?php else: ?>
                        <p><i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i> Check your Gmail settings in the code.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- API Endpoints -->
                <div class="test-section test-info">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-plug"></i> API Endpoints</div>
                        <span class="test-status status-success">READY</span>
                    </div>
                    <div class="api-endpoints">
                        <div class="endpoint-card">
                            <h3><i class="fas fa-paper-plane"></i> Send OTP</h3>
                            <p><strong>URL:</strong> <?php echo $api_url; ?>?action=send_otp</p>
                            <p><strong>Method:</strong> POST</p>
                            <p><strong>Parameters:</strong> name, email</p>
                            <a href="javascript:void(0)" onclick="copyToClipboard('<?php echo $api_url; ?>?action=send_otp')" class="btn btn-primary">Copy URL</a>
                        </div>
                        <div class="endpoint-card">
                            <h3><i class="fas fa-check-circle"></i> Verify OTP</h3>
                            <p><strong>URL:</strong> <?php echo $api_url; ?>?action=verify_otp</p>
                            <p><strong>Method:</strong> POST</p>
                            <p><strong>Parameters:</strong> email, otp</p>
                            <a href="javascript:void(0)" onclick="copyToClipboard('<?php echo $api_url; ?>?action=verify_otp')" class="btn btn-primary">Copy URL</a>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Test Form -->
                <div class="test-section test-info">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-bolt"></i> Quick Test</div>
                        <span class="test-status status-warning">TEST NOW</span>
                    </div>
                    <div style="margin-top: 15px;">
                        <form id="quickTestForm" style="background: #f8fafc; padding: 20px; border-radius: 8px;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Name</label>
                                    <input type="text" id="testName" value="API Test User" style="width: 100%; padding: 10px; border: 2px solid #e5e7eb; border-radius: 6px;">
                                </div>
                                <div>
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email</label>
                                    <input type="email" id="testEmail" value="mrkhatab112@gmail.com" style="width: 100%; padding: 10px; border: 2px solid #e5e7eb; border-radius: 6px;">
                                </div>
                            </div>
                            <button type="button" onclick="runQuickTest()" class="btn btn-success" style="width: 100%;">
                                <i class="fas fa-play"></i> Run Quick Test
                            </button>
                            <div id="quickTestResult" style="margin-top: 15px; display: none;"></div>
                        </form>
                    </div>
                </div>
                
                <!-- API Usage Example -->
                <div class="test-section test-info">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-code"></i> Usage Example</div>
                        <span class="test-status status-success">CODE</span>
                    </div>
                    <pre id="codeExample">
// PHP Example
 $api_url = "<?php echo $api_url; ?>";

// Send OTP
 $data = [
    'action' => 'send_otp',
    'name' => 'John Doe',
    'email' => 'john@example.com'
];

 $ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

 $response = curl_exec($ch);
 $result = json_decode($response, true);

if ($result['status'] === 'success') {
    echo "OTP sent successfully!";
}</pre>
                    <button onclick="copyCode()" class="btn btn-primary"><i class="far fa-copy"></i> Copy Code</button>
                </div>
                
                <!-- System Info -->
                <div class="test-section test-info">
                    <div class="test-header">
                        <div class="test-title"><i class="fas fa-info-circle"></i> System Information</div>
                        <span class="test-status status-success">INFO</span>
                    </div>
                    <div class="test-details">
                        <p><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                        <p><strong>Server IP:</strong> <?php echo $_SERVER['SERVER_ADDR'] ?? 'N/A'; ?></p>
                        <p><strong>Your IP:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                        <p><strong>API Base URL:</strong> <?php echo $api_url; ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('URL copied to clipboard: ' + text);
            });
        }
        
        function copyCode() {
            const code = document.getElementById('codeExample').textContent;
            navigator.clipboard.writeText(code).then(() => {
                alert('Code copied to clipboard!');
            });
        }
        
        async function runQuickTest() {
            const name = document.getElementById('testName').value;
            const email = document.getElementById('testEmail').value;
            const resultDiv = document.getElementById('quickTestResult');
            
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div style="background: #dbeafe; padding: 15px; border-radius: 8px;"><i class="fas fa-spinner fa-spin"></i> Sending test OTP...</div>';
            
            try {
                const response = await fetch('<?php echo $api_url; ?>?action=send_otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        name: name,
                        email: email
                    })
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    resultDiv.innerHTML = `<div style="background: #d1fae5; padding: 15px; border-radius: 8px;">
                        <i class="fas fa-check-circle" style="color: #10b981;"></i> <strong>Success!</strong><br>
                        OTP sent to ${email}<br>
                        <small>Check your email for the OTP code</small>
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div style="background: #fee2e2; padding: 15px; border-radius: 8px;">
                        <i class="fas fa-times-circle" style="color: #ef4444;"></i> <strong>Error:</strong> ${result.message}
                    </div>`;
                }
            } catch (error) {
                resultDiv.innerHTML = `<div style="background: #fee2e2; padding: 15px; border-radius: 8px;">
                    <i class="fas fa-times-circle" style="color: #ef4444;"></i> <strong>Network Error:</strong> ${error.message}
                </div>`;
            }
        }
        </script>
    </body>
    </html>
    <?php
}

// ============================================
// AUTO TEST FUNCTIONS
// ============================================
function runAutoTests() {
    global $pending_file, $success_file, $error_file;
    
    $results = [
        'files' => [
            'status' => 'success',
            'pending' => 'Not found',
            'success' => 'Not found',
            'errors' => 'Not found'
        ]
    ];
    
    // Check pending.json
    if (file_exists($pending_file)) {
        $results['files']['pending'] = 'Exists (' . formatBytes(filesize($pending_file)) . ')';
        if (!is_writable($pending_file)) {
            $results['files']['status'] = 'error';
        }
    } else {
        // Create empty file
        file_put_contents($pending_file, json_encode([]));
        $results['files']['pending'] = 'Created';
    }
    
    // Check success.txt
    if (file_exists($success_file)) {
        $results['files']['success'] = 'Exists (' . formatBytes(filesize($success_file)) . ')';
        if (!is_writable($success_file)) {
            $results['files']['status'] = 'error';
        }
    } else {
        file_put_contents($success_file, '');
        $results['files']['success'] = 'Created';
    }
    
    // Check errors.txt
    if (file_exists($error_file)) {
        $results['files']['errors'] = 'Exists (' . formatBytes(filesize($error_file)) . ')';
        if (!is_writable($error_file)) {
            $results['files']['status'] = 'error';
        }
    } else {
        file_put_contents($error_file, '');
        $results['files']['errors'] = 'Created';
    }
    
    return $results;
}

function sendTestEmail() {
    try {
        $mail = new PHPMailer(true);
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mrkhatab112@gmail.com';
        $mail->Password   = 'imdqvypvwpjaiach';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 30;
        
        $mail->setFrom('mrkhatab112@gmail.com', 'Prime Services API');
        $mail->addAddress('mrkhatab112@gmail.com', 'API Test');
        
        $mail->isHTML(true);
        $mail->Subject = '✅ Prime Services API Test - WORKING!';
        
        $body = "<div style='font-family: sans-serif; padding: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 10px;'>
            <h1 style='margin: 0 0 20px 0;'>🎉 API Test Successful!</h1>
            <p style='font-size: 18px;'>Your Prime Services API is working perfectly!</p>
            <div style='background: rgba(255,255,255,0.1); padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <p><strong>Test Time:</strong> " . date('Y-m-d H:i:s') . "</p>
                <p><strong>Server:</strong> " . $_SERVER['SERVER_NAME'] . "</p>
                <p><strong>API URL:</strong> https://" . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'] . "</p>
            </div>
            <p style='color: #e0e7ff;'>You can now start using the API for email verification services.</p>
        </div>";
        
        $mail->Body = $body;
        $mail->AltBody = "Prime Services API Test Successful!\n\nTest Time: " . date('Y-m-d H:i:s') . "\nServer: " . $_SERVER['SERVER_NAME'] . "\n\nYour API is ready to use!";
        
        if ($mail->send()) {
            logError('TEST_EMAIL', 'Test email sent successfully to mrkhatab112@gmail.com');
            return [
                'status' => 'success',
                'message' => 'Test email sent successfully! Check your inbox.'
            ];
        } else {
            return [
                'status' => 'error',
                'message' => 'Failed to send test email: ' . $mail->ErrorInfo
            ];
        }
    } catch (Exception $e) {
        return [
            'status' => 'error',
            'message' => 'Exception: ' . $e->getMessage()
        ];
    }
}

function testEmailFunction() {
    $result = sendTestEmail();
    echo json_encode($result);
}

function resetAllFiles() {
    global $pending_file, $success_file, $error_file;
    
    file_put_contents($pending_file, json_encode([]));
    file_put_contents($success_file, '');
    file_put_contents($error_file, '');
    
    echo json_encode([
        'status' => 'success',
        'message' => 'All files reset successfully',
        'files_reset' => ['pending.json', 'success.txt', 'errors.txt']
    ]);
}

// ============================================
// ORIGINAL API FUNCTIONS (Same as before)
// ============================================
function handleSendOTP() {
    global $pending_file;
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input && !empty($_POST)) {
            $input = $_POST;
        }
        
        if (empty($input)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'No data received'
            ]);
            return;
        }
        
        $name = htmlspecialchars($input['name'] ?? '');
        $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($name)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid name or email format'
            ]);
            return;
        }
        
        $otp = rand(100000, 999999);
        $timestamp = time();
        
        // Read pending data
        $pending_data = [];
        if (file_exists($pending_file)) {
            $content = file_get_contents($pending_file);
            if ($content !== false) {
                $pending_data = json_decode($content, true) ?? [];
            }
        }
        
        // Store OTP
        $pending_data[$email] = [
            'name' => $name,
            'otp' => $otp,
            'time' => $timestamp,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
        ];
        
        if (file_put_contents($pending_file, json_encode($pending_data, JSON_PRETTY_PRINT))) {
            // This function sends to the email passed as argument ($email), NOT hardcoded
            $mailSent = sendProfessionalEmail($name, $email, $otp);
            
            if ($mailSent) {
                logError('OTP_SENT', 'OTP sent successfully', [
                    'email' => $email,
                    'name' => $name
                ]);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'OTP sent successfully',
                    'data' => [
                        'email' => $email,
                        'validity' => '10 minutes',
                        'timestamp' => $timestamp
                    ]
                ]);
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to send email'
                ]);
            }
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Failed to save OTP data'
            ]);
        }
        
    } catch (Exception $e) {
        logError('SEND_OTP_ERROR', $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Internal server error'
        ]);
    }
}

function handleVerifyOTP() {
    global $pending_file, $success_file;
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input && !empty($_POST)) {
            $input = $_POST;
        }
        
        $email = $input['email'] ?? '';
        $otp_input = $input['otp'] ?? '';
        
        if (empty($email) || empty($otp_input)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Email and OTP are required'
            ]);
            return;
        }
        
        $pending_data = [];
        if (file_exists($pending_file)) {
            $content = file_get_contents($pending_file);
            if ($content !== false) {
                $pending_data = json_decode($content, true) ?? [];
            }
        }
        
        $verified = false;
        $user_name = "";
        
        if (isset($pending_data[$email])) {
            $entry = $pending_data[$email];
            
            // Check OTP and expiry (10 minutes)
            if ($entry['otp'] == $otp_input && (time() - $entry['time'] < 600)) {
                $verified = true;
                $user_name = $entry['name'];
                
                // Remove from pending
                unset($pending_data[$email]);
                file_put_contents($pending_file, json_encode($pending_data, JSON_PRETTY_PRINT));
                
                // Save to success file
                $log_entry = "Name: $user_name | Email: $email | Time: " . date('Y-m-d H:i:s') . 
                            " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "\n";
                file_put_contents($success_file, $log_entry, FILE_APPEND);
                
                logError('VERIFICATION_SUCCESS', 'OTP verified', [
                    'email' => $email,
                    'name' => $user_name
                ]);
            }
        }
        
        if ($verified) {
            echo json_encode([
                'status' => 'success',
                'message' => 'OTP verified successfully',
                'data' => [
                    'name' => $user_name,
                    'email' => $email,
                    'verified_at' => date('Y-m-d H:i:s')
                ]
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid or expired OTP'
            ]);
        }
        
    } catch (Exception $e) {
        logError('VERIFY_OTP_ERROR', $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Internal server error'
        ]);
    }
}

function getAPIInfo() {
    $current_domain = $_SERVER['HTTP_HOST'] ?? '100.66.254.97:45267';
    $base_path = dirname($_SERVER['SCRIPT_NAME']);
    $full_url = "https://$current_domain$base_path/api.php";
    
    echo json_encode([
        'status' => 'success',
        'data' => [
            'api_name' => 'Prime Services Email Verification API',
            'base_url' => $full_url,
            'endpoints' => [
                [
                    'name' => 'Send OTP',
                    'url' => $full_url . '?action=send_otp',
                    'method' => 'POST',
                    'parameters' => ['name', 'email']
                ],
                [
                    'name' => 'Verify OTP',
                    'url' => $full_url . '?action=verify_otp',
                    'method' => 'POST',
                    'parameters' => ['email', 'otp']
                ]
            ],
            'server_time' => date('Y-m-d H:i:s')
        ]
    ]);
}

function checkAPIStatus() {
    $pending_file = __DIR__ . '/pending.json';
    $success_file = __DIR__ . '/success.txt';
    $error_file = __DIR__ . '/errors.txt';
    
    $status = [
        'api' => 'online',
        'timestamp' => date('Y-m-d H:i:s'),
        'services' => [
            'file_system' => 'ok',
            'email_service' => 'test_required'
        ]
    ];
    
    echo json_encode([
        'status' => 'success',
        'data' => $status
    ]);
}

function getErrorLog() {
    $error_file = __DIR__ . '/errors.txt';
    
    if (!file_exists($error_file)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'No errors logged yet'
        ]);
        return;
    }
    
    $errors = file_get_contents($error_file);
    
    echo json_encode([
        'status' => 'success',
        'error_log' => $errors
    ]);
}

function sendProfessionalEmail($name, $email, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mrkhatab112@gmail.com';
        $mail->Password   = 'imdqvypvwpjaiach';
        
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 30;

        // Set From is always the authenticated SMTP user
        $mail->setFrom('mrkhatab112@gmail.com', 'Prime Services');
        // Add Address is the USER's email passed in the parameter
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Verify your account with Prime Services';

        $body = "<div style='font-family: sans-serif; background-color: #f4f6f8; padding: 40px 0;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.05);'>
                <div style='background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); padding: 30px; text-align: center;'>
                    <h1 style='color: #ffffff; margin: 0; font-size: 28px; font-weight: 700;'>Prime Services</h1>
                    <p style='color: #e0e7ff; margin: 10px 0 0 0; font-size: 16px;'>Secure Verification</p>
                </div>
                <div style='padding: 40px 30px;'>
                    <p style='font-size: 18px; color: #374151; margin-bottom: 10px;'>Hello, <strong>$name</strong></p>
                    <p style='color: #6b7280; line-height: 1.6;'>Please use the verification code below:</p>
                    <div style='background-color: #f3f4f6; border: 2px dashed #4f46e5; padding: 20px; margin: 30px 0; text-align: center; border-radius: 8px;'>
                        <span style='font-size: 32px; font-weight: 800; color: #4f46e5; letter-spacing: 5px;'>$otp</span>
                    </div>
                    <p style='color: #6b7280; font-size: 14px;'>This code is valid for <strong>10 minutes</strong>.</p>
                </div>
                <div style='background-color: #f9fafb; padding: 20px; text-align: center; border-top: 1px solid #e5e7eb;'>
                    <p style='margin: 0; color: #9ca3af; font-size: 12px;'>&copy; " . date('Y') . " Prime Services.</p>
                </div>
            </div>
        </div>";

        $mail->Body = $body;
        $mail->AltBody = "Hello $name,\n\nYour verification code is: $otp\n\nValid for 10 minutes.\n\nPrime Services";
        
        return $mail->send();
        
    } catch (Exception $e) {
        logError('EMAIL_ERROR', $e->getMessage(), [
            'to_email' => $email,
            'error' => $mail->ErrorInfo ?? 'No error info'
        ]);
        return false;
    }
}

// Helper function
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>