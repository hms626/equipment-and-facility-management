<?php
/**
 * Centralized Email Notification Functions
 * Uses PHPMailer to send emails to users and admins
 */

require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Get SMTP configuration
 */
function getSMTPConfig() {
    return [
        'host' => 'smtp.gmail.com',
        'username' => 'feuroosevelt.efms@gmail.com',
        'password' => 'hmma evqz itgx ofur',
        'port' => 587,
        'from_email' => 'feuroosevelt.efms@gmail.com',
        'from_name' => 'EFMS System'
    ];
}

/**
 * Send email notification
 * @param string $toEmail Recipient email
 * @param string $toName Recipient name
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return bool Success status
 */
function sendEmailNotification($toEmail, $toName, $subject, $body) {
    if (empty($toEmail)) {
        return false;
    }
    
    try {
        $config = getSMTPConfig();
        $mail = new PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $config['port'];
        
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email send failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Send email to all admins
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return int Number of emails sent
 */
function sendEmailToAdmins($conn, $subject, $body) {
    $count = 0;
    $adminsQuery = $conn->query("SELECT email, CONCAT(fname, ' ', lname) AS name FROM users WHERE role = 'admin' AND email IS NOT NULL AND email != ''");
    if ($adminsQuery) {
        while ($admin = $adminsQuery->fetch_assoc()) {
            if (sendEmailNotification($admin['email'], $admin['name'], $subject, $body)) {
                $count++;
            }
        }
    }
    return $count;
}

/**
 * Get user email and name
 */
function getUserEmailInfo($conn, $user_id) {
    $stmt = $conn->prepare("SELECT email, CONCAT(fname, ' ', COALESCE(mname, ''), ' ', lname) AS name FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user ? ['email' => $user['email'], 'name' => trim($user['name'])] : null;
}

/**
 * Email template for incident created
 */
function getIncidentCreatedEmailBody($equipmentName, $incidentType, $severity = null, $incidentId, $dueDate, $notes = '') {
    $severityText = '';
    if ($severity && $incidentType === 'damaged') {
        $severityText = "<p><strong>Severity:</strong> " . ucfirst($severity) . "</p>";
    }
    
    $notesText = '';
    if ($notes) {
        $notesText = "<p><strong>Notes:</strong> " . htmlspecialchars($notes) . "</p>";
    }
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #dc2626;'>Equipment " . ucfirst($incidentType) . " Incident</h2>
            <p>Dear User,</p>
            <p>An incident has been recorded for the following equipment:</p>
            <div style='background: #f3f4f6; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                <p><strong>Equipment:</strong> " . htmlspecialchars($equipmentName) . "</p>
                <p><strong>Incident Type:</strong> " . ucfirst($incidentType) . "</p>
                <p><strong>Incident ID:</strong> #{$incidentId}</p>
                {$severityText}
                <p><strong>Due Date:</strong> {$dueDate}</p>
                {$notesText}
            </div>
            <p><strong>Action Required:</strong> Please coordinate with the office regarding this matter before the due date.</p>
            <p>You can view more details in your dashboard under 'Incidents and Restrictions'.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for incident settled
 */
function getIncidentSettledEmailBody($incidentId, $equipmentName) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #16a34a;'>Incident Settled</h2>
            <p>Dear User,</p>
            <p>Your incident has been marked as settled:</p>
            <div style='background: #f0fdf4; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #16a34a;'>
                <p><strong>Incident ID:</strong> #{$incidentId}</p>
                <p><strong>Equipment:</strong> " . htmlspecialchars($equipmentName) . "</p>
            </div>
            <p>Any related borrowing restrictions have been lifted. You can now make new bookings.</p>
            <p>Thank you for your cooperation.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for incident escalated
 */
function getIncidentEscalatedEmailBody($incidentId, $equipmentName, $escalatedTo, $reason = '') {
    $escalatedToText = $escalatedTo === 'student_affairs' ? 'Student Affairs' : 'Department Head';
    $reasonText = $reason ? "<p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>" : '';
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #dc2626;'>Incident Escalated</h2>
            <p>Dear User,</p>
            <p>Your incident has been escalated:</p>
            <div style='background: #fef2f2; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                <p><strong>Incident ID:</strong> #{$incidentId}</p>
                <p><strong>Equipment:</strong> " . htmlspecialchars($equipmentName) . "</p>
                <p><strong>Escalated To:</strong> {$escalatedToText}</p>
                {$reasonText}
            </div>
            <p><strong>Important:</strong> A borrowing restriction has been applied to your account. Please coordinate with the office to resolve this matter.</p>
            <p>You can view more details in your dashboard under 'Incidents and Restrictions'.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for restriction applied
 */
function getRestrictionAppliedEmailBody($reason) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #dc2626;'>Borrowing Restriction Applied</h2>
            <p>Dear User,</p>
            <p>A borrowing restriction has been applied to your account:</p>
            <div style='background: #fef2f2; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                <p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>
            </div>
            <p><strong>Impact:</strong> You will not be able to make new bookings until this restriction is lifted.</p>
            <p>Please coordinate with the office to resolve this matter.</p>
            <p>You can view more details in your dashboard under 'Incidents and Restrictions'.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for restriction lifted
 */
function getRestrictionLiftedEmailBody() {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #16a34a;'>Borrowing Restriction Lifted</h2>
            <p>Dear User,</p>
            <p>Your borrowing restriction has been lifted.</p>
            <div style='background: #f0fdf4; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #16a34a;'>
                <p>You can now make new bookings through the system.</p>
            </div>
            <p>Thank you for your cooperation.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for new booking request (to admin)
 */
function getNewBookingRequestEmailBody($userName, $itemName, $itemType, $quantity, $bookingId, $fromDate, $toDate = null) {
    $dateRange = $toDate ? "{$fromDate} to {$toDate}" : $fromDate;
    $itemTypeText = $itemType === 'equipment' ? 'Equipment' : 'Facility';
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #2563eb;'>New {$itemTypeText} Booking Request</h2>
            <p>Dear Admin,</p>
            <p>A new booking request has been submitted:</p>
            <div style='background: #eff6ff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #2563eb;'>
                <p><strong>Booking ID:</strong> #{$bookingId}</p>
                <p><strong>Requester:</strong> " . htmlspecialchars($userName) . "</p>
                <p><strong>{$itemTypeText}:</strong> " . htmlspecialchars($itemName) . "</p>
                <p><strong>Quantity:</strong> {$quantity}</p>
                <p><strong>Date:</strong> {$dateRange}</p>
            </div>
            <p>Please review and approve or reject this booking request in the admin dashboard.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for booking approved
 */
function getBookingApprovedEmailBody($itemName, $itemType, $bookingId, $fromDate, $toDate = null) {
    $dateRange = $toDate ? "{$fromDate} to {$toDate}" : $fromDate;
    $itemTypeText = $itemType === 'equipment' ? 'Equipment' : 'Facility';
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #16a34a;'>Booking Approved</h2>
            <p>Dear User,</p>
            <p>Your booking request has been approved:</p>
            <div style='background: #f0fdf4; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #16a34a;'>
                <p><strong>Booking ID:</strong> #{$bookingId}</p>
                <p><strong>{$itemTypeText}:</strong> " . htmlspecialchars($itemName) . "</p>
                <p><strong>Date:</strong> {$dateRange}</p>
            </div>
            <p>You can now proceed with your booking. Please coordinate with the office for pickup/access.</p>
            <p>You can view more details in your dashboard.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for booking rejected
 */
function getBookingRejectedEmailBody($itemName, $itemType, $bookingId, $reason = '') {
    $itemTypeText = $itemType === 'equipment' ? 'Equipment' : 'Facility';
    $reasonText = $reason ? "<p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>" : '';
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #dc2626;'>Booking Rejected</h2>
            <p>Dear User,</p>
            <p>Your booking request has been rejected:</p>
            <div style='background: #fef2f2; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                <p><strong>Booking ID:</strong> #{$bookingId}</p>
                <p><strong>{$itemTypeText}:</strong> " . htmlspecialchars($itemName) . "</p>
                {$reasonText}
            </div>
            <p>If you have questions, please contact the office.</p>
            <p>You can view more details in your dashboard.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for settlement request (to admin)
 */
function getSettlementRequestEmailBody($userName, $incidentId, $equipmentName) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #2563eb;'>Incident Settlement Request</h2>
            <p>Dear Admin,</p>
            <p>A user has requested to settle an incident:</p>
            <div style='background: #eff6ff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #2563eb;'>
                <p><strong>User:</strong> " . htmlspecialchars($userName) . "</p>
                <p><strong>Incident ID:</strong> #{$incidentId}</p>
                <p><strong>Equipment:</strong> " . htmlspecialchars($equipmentName) . "</p>
            </div>
            <p>Please review and confirm the settlement in the admin dashboard.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for password reset
 */
function getPasswordResetEmailBody($fullName, $username, $tempPassword) {
    return "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 4px; }
            .header { background: #1f2937; color: white; padding: 20px; border-radius: 4px 4px 0 0; margin: -20px -20px 20px -20px; }
            .credentials-box { background: #f9fafb; border: 1px solid #d1d5db; border-left: 4px solid #059669; border-radius: 4px; padding: 20px; margin: 20px 0; }
            .credential-item { margin: 10px 0; padding: 10px; background: white; border-radius: 4px; border: 1px solid #e5e7eb; }
            .credential-label { font-weight: bold; color: #374151; }
            .credential-value { font-family: 'Courier New', monospace; font-size: 16px; color: #1f2937; font-weight: bold; }
            .instructions { background: #f9fafb; border-left: 4px solid #6b7280; padding: 15px; margin: 20px 0; border-radius: 4px; border: 1px solid #e5e7eb; }
            .footer { font-size: 12px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1 style='margin: 0; font-size: 24px;'>Password Reset Request</h1>
                <p style='margin: 5px 0 0 0; opacity: 0.9;'>EFMS System</p>
            </div>
            
            <p>Dear " . htmlspecialchars($fullName) . ",</p>
            
            <p>Your password has been reset by an administrator. A temporary password has been generated for your account.</p>
            
            <div class='credentials-box'>
                <h3 style='margin-top: 0; color: #1f2937; font-size: 16px;'>Your Temporary Password</h3>
                <div class='credential-item'>
                    <div class='credential-label'>Username:</div>
                    <div class='credential-value'>{$username}</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>Temporary Password:</div>
                    <div class='credential-value'>{$tempPassword}</div>
                </div>
            </div>
            
            <p><strong style='color: #1f2937;'>IMPORTANT:</strong> This is a temporary password. You <strong>must</strong> change it when you log in.</p>
            
            <div class='instructions'>
                <h3 style='margin-top: 0; color: #1f2937; font-size: 16px;'>Next Steps:</h3>
                <ol style='margin: 10px 0; padding-left: 20px;'>
                    <li>Log in to the EFMS system using your username and the temporary password above</li>
                    <li><strong>Change your password immediately</strong> after logging in</li>
                    <li>If you did not request this password reset, please contact the administrator immediately</li>
                </ol>
            </div>
            
            <p><strong>Login URL:</strong> <a href='https://feurconnect.org/login.php' style='color: #2563eb;'>https://feurconnect.org/login.php</a></p>
            
            <div class='footer'>
                <p><strong>FEU Roosevelt College Marikina</strong></p>
                <p>This is an automated email from the EFMS System. Please do not reply to this email.</p>
                <p>For support, please contact your system administrator.</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Email template for new user welcome email
 */
function getNewUserWelcomeEmailBody($accessId, $password, $fullName, $passwordGenerated = false) {
    $passwordNote = $passwordGenerated 
        ? "<p><strong style='color: #dc2626;'>IMPORTANT:</strong> This is a temporary password. You <strong>must</strong> change it when you first log in.</p>"
        : "<p><strong style='color: #dc2626;'>IMPORTANT:</strong> Please change your password when you first log in for security.</p>";
    
    return "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
            .header { background: linear-gradient(135deg, #047857 0%, #059669 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; margin: -20px -20px 20px -20px; }
            .credentials-box { background: #f0fdf4; border: 2px solid #16a34a; border-radius: 8px; padding: 20px; margin: 20px 0; }
            .credential-item { margin: 10px 0; padding: 10px; background: white; border-radius: 5px; }
            .credential-label { font-weight: bold; color: #047857; }
            .credential-value { font-family: 'Courier New', monospace; font-size: 16px; color: #059669; font-weight: bold; }
            .instructions { background: #eff6ff; border-left: 4px solid #2563eb; padding: 15px; margin: 20px 0; border-radius: 5px; }
            .footer { font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 15px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1 style='margin: 0; font-size: 24px;'>Welcome to FEU Roosevelt EFMS</h1>
                <p style='margin: 5px 0 0 0; opacity: 0.9;'>Equipment and Facility Management System</p>
            </div>
            
            <p>Dear " . htmlspecialchars($fullName) . ",</p>
            
            <p>Your account has been successfully created in the EFMS (Equipment and Facility Management System).</p>
            
            <div class='credentials-box'>
                <h3 style='margin-top: 0; color: #047857;'>Your Login Credentials</h3>
                <div class='credential-item'>
                    <div class='credential-label'>Access ID (Username):</div>
                    <div class='credential-value'>{$accessId}</div>
                </div>
                <div class='credential-item'>
                    <div class='credential-label'>Password:</div>
                    <div class='credential-value'>{$password}</div>
                </div>
            </div>
            
            {$passwordNote}
            
            <div class='instructions'>
                <h3 style='margin-top: 0; color: #1f2937; font-size: 16px;'>Next Steps:</h3>
                <ol style='margin: 10px 0; padding-left: 20px;'>
                    <li>Log in to the EFMS system using your Access ID and password above</li>
                    <li><strong>Change your password immediately</strong> after your first login</li>
                    <li>Explore the system to book equipment and facilities</li>
                    <li>If you have any questions, contact the system administrator</li>
                </ol>
            </div>
            
            <p><strong>Login URL:</strong> <a href='https://feurconnect.org/login.php' style='color: #2563eb;'>https://feurconnect.org/login.php</a></p>
            
            <p>We're excited to have you on board! If you need assistance, please don't hesitate to reach out.</p>
            
            <div class='footer'>
                <p><strong>FEU Roosevelt College Marikina</strong></p>
                <p>This is an automated email from the EFMS System. Please do not reply to this email.</p>
                <p>For support, please contact your system administrator.</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Email template for forgot password request (to user)
 */
function getForgotPasswordRequestEmailBody($fullName, $username) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #2563eb;'>Password Reset Request Received</h2>
            <p>Dear " . htmlspecialchars($fullName) . ",</p>
            <p>We have received your password reset request for your account:</p>
            <div style='background: #eff6ff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #2563eb;'>
                <p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>
            </div>
            <p><strong>What happens next?</strong></p>
            <ol style='margin: 15px 0; padding-left: 20px;'>
                <li>An administrator will review your request</li>
                <li>If approved, your password will be reset</li>
                <li>You will receive another email with your new temporary password</li>
                <li>You must change your password immediately after logging in</li>
            </ol>
            <p><strong>Important:</strong> If you did not request this password reset, please contact the administrator immediately.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for forgot password request (to admin)
 */
function getForgotPasswordAdminEmailBody($fullName, $username, $email, $reason = '') {
    $reasonText = $reason ? "<p><strong>Reason:</strong> " . htmlspecialchars($reason) . "</p>" : "<p><strong>Reason:</strong> Not provided</p>";
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 4px;'>
            <h2 style='color: #1f2937; font-size: 20px; margin-top: 0;'>Password Reset Request - Action Required</h2>
            <p>Dear Administrator,</p>
            <p>A user has requested a password reset:</p>
            <div style='background: #f9fafb; padding: 15px; border-radius: 4px; margin: 15px 0; border-left: 4px solid #059669; border: 1px solid #e5e7eb;'>
                <p><strong>User:</strong> " . htmlspecialchars($fullName) . "</p>
                <p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                {$reasonText}
            </div>
            <p><strong>Action Required:</strong> Please review this request in the admin dashboard and reset the user's password if the request is legitimate.</p>
            <p>You can access the Password Reset Requests page to view and manage this request.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for forgot password security check (to user) - simple "confirm or ignore"
 */
function getForgotPasswordSecurityCheckEmailBody($fullName, $username, $confirmUrl) {
    return "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 4px; }
            .header { background: #1f2937; color: white; padding: 20px; border-radius: 4px 4px 0 0; margin: -20px -20px 20px -20px; }
            .security-box { background: #f9fafb; border: 1px solid #d1d5db; border-left: 4px solid #2563eb; border-radius: 4px; padding: 20px; margin: 20px 0; }
            .button { display: inline-block; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 10px 5px 10px 0; font-weight: bold; }
            .button-confirm { background: #16a34a; }
            .button-confirm:hover { background: #15803d; }
            .footer { font-size: 12px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1 style='margin: 0; font-size: 24px;'>Password Reset Request for Your EFMS Account</h1>
                <p style='margin: 5px 0 0 0; opacity: 0.9;'>Security verification</p>
            </div>
            
            <p>Dear " . htmlspecialchars($fullName) . ",</p>
            
            <div class='security-box'>
                <h2 style='margin-top: 0; color: #1f2937; font-size: 18px;'>Password Reset Request Details</h2>
                <p>We received a request to reset the password for your EFMS account.</p>
                <p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>
                <p><strong>Request Time:</strong> " . date('M d, Y H:i') . " (system time)</p>
            </div>
            
            <p><strong>If you made this request:</strong></p>
            <p>Click the button below to confirm. This link expires in 24 hours.</p>
            <p style='margin-top: 12px;'>
                <a href='" . htmlspecialchars($confirmUrl) . "' class='button button-confirm'>Confirm Password Reset Request</a>
            </p>
            
            <hr style='border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;'/>
            
            <p><strong>If you did NOT make this request:</strong></p>
            <ul style='margin: 10px 0 15px 20px;'>
                <li>You can safely ignore this email.</li>
                <li>Your current password will remain unchanged.</li>
                <li>No further action is needed.</li>
            </ul>
            
            <p style='margin-top: 10px;'><strong>Security note:</strong> Password resets require access to this email account and administrator approval. Your account remains secure.</p>
            
            <div class='footer'>
                <p><strong>FEU Roosevelt College Marikina</strong></p>
                <p>This is an automated email from the EFMS System. Please do not reply to this email.</p>
                <p>For support, please contact your system administrator.</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Email template for password reset request REJECTED
 */
function getPasswordResetRejectedEmailBody($fullName, $username, $reason = '') {
    $reasonText = $reason
        ? "<p><strong>Reason provided by administrator:</strong><br>" . nl2br(htmlspecialchars($reason)) . "</p>"
        : "<p>No specific reason was provided.</p>";
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 4px;'>
            <h2 style='color: #b91c1c; font-size: 20px; margin-top: 0;'>Password Reset Request Update</h2>
            <p>Dear " . htmlspecialchars($fullName) . ",</p>
            <p>Your recent password reset request for your EFMS account has been <strong>rejected</strong>.</p>
            <div style='background: #fef2f2; padding: 15px; border-radius: 4px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                <p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>
                {$reasonText}
            </div>
            <p>If you still need help accessing your account, please contact the administrator or IT support.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

/**
 * Email template for when user notifies admin that email is compromised
 */
function getEmailCompromisedNotificationBody($fullName, $username, $email) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #dc2626; font-size: 20px; margin-top: 0;'>URGENT: Email Account Compromised Alert</h2>
            <p>Dear Administrator,</p>
            <p><strong>A user has reported that their email account may be compromised:</strong></p>
            <div style='background: #f9fafb; padding: 15px; border-radius: 4px; margin: 15px 0; border-left: 4px solid #dc2626; border: 1px solid #e5e7eb;'>
                <p><strong>User:</strong> " . htmlspecialchars($fullName) . "</p>
                <p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
            </div>
            <p><strong>Action Required:</strong> Please review the password reset request for this user in the admin dashboard and take appropriate security measures. This may indicate:</p>
            <ul style='margin: 15px 0; padding-left: 20px;'>
                <li>The user's email account has been compromised</li>
                <li>An unauthorized person is attempting to reset the password</li>
                <li>Immediate account security review is recommended</li>
            </ul>
            <p>You can access the Password Reset Requests page to view and manage this request.</p>
            <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
        </div>
    </body>
    </html>";
}

