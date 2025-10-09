<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Notifications Management';

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_bulk_email') {
        $subject = sanitizeInput($_POST['subject']);
        $message = $_POST['message'];
        $recipients = $_POST['recipients'];
        
        if (empty($subject) || empty($message)) {
            $error = 'Please fill in all required fields';
        } else {
            $sent_count = 0;
            $failed_count = 0;
            
            if ($recipients === 'all_students') {
                $query = "SELECT email FROM Students WHERE is_active_voter = 1";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } elseif ($recipients === 'candidates') {
                $query = "SELECT DISTINCT s.email FROM Students s 
                          JOIN Candidates c ON s.student_id = c.student_id 
                          WHERE c.is_approved = 1";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            
            foreach ($emails as $email) {
                if (sendEmail($email, $subject, $message)) {
                    $sent_count++;
                } else {
                    $failed_count++;
                }
            }
            
            $success = "Email sent successfully! Sent: $sent_count, Failed: $failed_count";
            logActivity('BULK_EMAIL_SENT', "Bulk email sent to $sent_count recipients");
        }
        
    } elseif ($action === 'send_bulk_sms') {
        $message = sanitizeInput($_POST['sms_message']);
        $recipients = $_POST['sms_recipients'];
        
        if (empty($message)) {
            $error = 'Please enter a message';
        } else {
            $sent_count = 0;
            $failed_count = 0;
            
            if ($recipients === 'all_students') {
                $query = "SELECT phone_number FROM Students WHERE is_active_voter = 1 AND phone_number IS NOT NULL";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $phones = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } elseif ($recipients === 'candidates') {
                $query = "SELECT DISTINCT s.phone_number FROM Students s 
                          JOIN Candidates c ON s.student_id = c.student_id 
                          WHERE c.is_approved = 1 AND s.phone_number IS NOT NULL";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $phones = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            
            foreach ($phones as $phone) {
                if (sendSMS($phone, $message)) {
                    $sent_count++;
                } else {
                    $failed_count++;
                }
            }
            
            $success = "SMS sent successfully! Sent: $sent_count, Failed: $failed_count";
            logActivity('BULK_SMS_SENT', "Bulk SMS sent to $sent_count recipients");
        }
    }
}

// Get notification statistics
$email_stats_query = "SELECT COUNT(*) as total FROM Students WHERE is_active_voter = 1";
$email_stats_stmt = $conn->prepare($email_stats_query);
$email_stats_stmt->execute();
$email_stats = $email_stats_stmt->fetch();

$sms_stats_query = "SELECT COUNT(*) as total FROM Students WHERE is_active_voter = 1 AND phone_number IS NOT NULL";
$sms_stats_stmt = $conn->prepare($sms_stats_query);
$sms_stats_stmt->execute();
$sms_stats = $sms_stats_stmt->fetch();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Notifications Management</h1>
                <p class="text-gray-600 mt-2">Send bulk emails and SMS to students and candidates</p>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 alert-auto-hide">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $success; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 alert-auto-hide">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $error; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 rounded-lg">
                    <i class="fas fa-envelope text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Email Recipients</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($email_stats['total']); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 rounded-lg">
                    <i class="fas fa-sms text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">SMS Recipients</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($sms_stats['total']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Email Notification -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
        <div class="flex items-center mb-6">
            <div class="p-2 bg-blue-100 rounded-lg mr-3">
                <i class="fas fa-envelope text-blue-600"></i>
            </div>
            <h2 class="text-lg font-semibold text-gray-900">Send Bulk Email</h2>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="send_bulk_email">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                    <input type="text" id="subject" name="subject" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                           placeholder="Enter email subject">
                </div>
                
                <div>
                    <label for="recipients" class="block text-sm font-medium text-gray-700 mb-2">Recipients</label>
                    <select id="recipients" name="recipients" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <option value="">Select recipients</option>
                        <option value="all_students">All Students (<?php echo $email_stats['total']; ?>)</option>
                        <option value="candidates">Candidates Only</option>
                    </select>
                </div>
            </div>
            
            <div>
                <label for="message" class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                <textarea id="message" name="message" rows="8" required
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                          placeholder="Enter your message here..."></textarea>
            </div>
            
            <div class="flex items-center justify-end">
                <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-paper-plane mr-2"></i>Send Email
                </button>
            </div>
        </form>
    </div>

    <!-- SMS Notification -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center mb-6">
            <div class="p-2 bg-green-100 rounded-lg mr-3">
                <i class="fas fa-sms text-green-600"></i>
            </div>
            <h2 class="text-lg font-semibold text-gray-900">Send Bulk SMS</h2>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="send_bulk_sms">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="sms_recipients" class="block text-sm font-medium text-gray-700 mb-2">Recipients</label>
                    <select id="sms_recipients" name="sms_recipients" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <option value="">Select recipients</option>
                        <option value="all_students">All Students (<?php echo $sms_stats['total']; ?>)</option>
                        <option value="candidates">Candidates Only</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Character Count</label>
                    <div class="px-4 py-3 bg-gray-50 rounded-lg">
                        <span id="char_count" class="text-sm text-gray-600">0 / 160 characters</span>
                    </div>
                </div>
            </div>
            
            <div>
                <label for="sms_message" class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                <textarea id="sms_message" name="sms_message" rows="4" required maxlength="160"
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                          placeholder="Enter your SMS message here..."></textarea>
                <p class="text-sm text-gray-500 mt-1">Maximum 160 characters</p>
            </div>
            
            <div class="flex items-center justify-end">
                <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition duration-200">
                    <i class="fas fa-sms mr-2"></i>Send SMS
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Character count for SMS
    document.getElementById('sms_message').addEventListener('input', function() {
        const charCount = this.value.length;
        const charCountElement = document.getElementById('char_count');
        charCountElement.textContent = `${charCount} / 160 characters`;
        
        if (charCount > 160) {
            charCountElement.classList.add('text-red-600');
        } else {
            charCountElement.classList.remove('text-red-600');
        }
    });

    // Form validation
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const action = this.querySelector('input[name="action"]').value;
            
            if (action === 'send_bulk_email') {
                const subject = this.querySelector('input[name="subject"]').value;
                const message = this.querySelector('textarea[name="message"]').value;
                const recipients = this.querySelector('select[name="recipients"]').value;
                
                if (!subject || !message || !recipients) {
                    e.preventDefault();
                    alert('Please fill in all fields');
                    return;
                }
                
                if (!confirm('Are you sure you want to send this bulk email?')) {
                    e.preventDefault();
                }
            } else if (action === 'send_bulk_sms') {
                const message = this.querySelector('textarea[name="sms_message"]').value;
                const recipients = this.querySelector('select[name="sms_recipients"]').value;
                
                if (!message || !recipients) {
                    e.preventDefault();
                    alert('Please fill in all fields');
                    return;
                }
                
                if (message.length > 160) {
                    e.preventDefault();
                    alert('SMS message is too long (maximum 160 characters)');
                    return;
                }
                
                if (!confirm('Are you sure you want to send this bulk SMS?')) {
                    e.preventDefault();
                }
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>
