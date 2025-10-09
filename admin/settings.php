<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'System Settings';

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Get current settings
$query = "SELECT * FROM SchoolSettings WHERE setting_id = 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$settings = $stmt->fetch();

if (!$settings) {
    // Create default settings
    $query = "INSERT INTO SchoolSettings (school_name, academic_year, contact_email, default_timezone) 
              VALUES ('Your School Name', 2025, 'admin@school.edu', 'Africa/Kampala')";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $query = "SELECT * FROM SchoolSettings WHERE setting_id = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $settings = $stmt->fetch();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'general') {
        $school_name = sanitizeInput($_POST['school_name']);
        $school_motto = sanitizeInput($_POST['school_motto']);
        $academic_year = intval($_POST['academic_year']);
        $contact_email = sanitizeInput($_POST['contact_email']);
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        
        $query = "UPDATE SchoolSettings SET 
                  school_name = :school_name,
                  school_motto = :school_motto,
                  academic_year = :academic_year,
                  contact_email = :contact_email,
                  maintenance_mode_enabled = :maintenance_mode
                  WHERE setting_id = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':school_name', $school_name);
        $stmt->bindParam(':school_motto', $school_motto);
        $stmt->bindParam(':academic_year', $academic_year);
        $stmt->bindParam(':contact_email', $contact_email);
        $stmt->bindParam(':maintenance_mode', $maintenance_mode);
        
        if ($stmt->execute()) {
            $success = 'General settings updated successfully';
            logActivity('SETTINGS_UPDATED', 'General settings updated');
        } else {
            $error = 'Failed to update settings';
        }
        
    } elseif ($action === 'email') {
        $smtp_server = sanitizeInput($_POST['smtp_server']);
        $smtp_port = intval($_POST['smtp_port']);
        $smtp_username = sanitizeInput($_POST['smtp_username']);
        $smtp_password = $_POST['smtp_password'];
        
        $smtp_password_hash = !empty($smtp_password) ? hashPassword($smtp_password) : $settings['smtp_password_hash'];
        
        $query = "UPDATE SchoolSettings SET 
                  smtp_server = :smtp_server,
                  smtp_port = :smtp_port,
                  smtp_username = :smtp_username,
                  smtp_password_hash = :smtp_password_hash
                  WHERE setting_id = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':smtp_server', $smtp_server);
        $stmt->bindParam(':smtp_port', $smtp_port);
        $stmt->bindParam(':smtp_username', $smtp_username);
        $stmt->bindParam(':smtp_password_hash', $smtp_password_hash);
        
        if ($stmt->execute()) {
            $success = 'Email settings updated successfully';
            logActivity('SETTINGS_UPDATED', 'Email settings updated');
        } else {
            $error = 'Failed to update email settings';
        }
        
    } elseif ($action === 'sms') {
        $sms_api_url = sanitizeInput($_POST['sms_api_url']);
        $sms_username = sanitizeInput($_POST['sms_username']);
        $sms_password = $_POST['sms_password'];
        
        $sms_password_hash = !empty($sms_password) ? hashPassword($sms_password) : $settings['sms_password_hash'];
        
        $query = "UPDATE SchoolSettings SET 
                  sms_api_url = :sms_api_url,
                  sms_username = :sms_username,
                  sms_password_hash = :sms_password_hash
                  WHERE setting_id = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sms_api_url', $sms_api_url);
        $stmt->bindParam(':sms_username', $sms_username);
        $stmt->bindParam(':sms_password_hash', $sms_password_hash);
        
        if ($stmt->execute()) {
            $success = 'SMS settings updated successfully';
            logActivity('SETTINGS_UPDATED', 'SMS settings updated');
        } else {
            $error = 'Failed to update SMS settings';
        }
    }
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">System Settings</h1>
                <p class="text-gray-600 mt-2">Configure system-wide settings and preferences</p>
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

    <!-- Settings Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8 px-6" aria-label="Tabs">
                <button onclick="showTab('general')" id="general-tab" class="tab-button active py-4 px-1 border-b-2 border-primary-500 font-medium text-sm text-primary-600">
                    <i class="fas fa-cog mr-2"></i>General
                </button>
                <button onclick="showTab('email')" id="email-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-envelope mr-2"></i>Email
                </button>
                <button onclick="showTab('sms')" id="sms-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-sms mr-2"></i>SMS
                </button>
            </nav>
        </div>

        <div class="p-6">
            <!-- General Settings -->
            <div id="general-content" class="tab-content">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="general">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="school_name" class="block text-sm font-medium text-gray-700 mb-2">School Name</label>
                            <input type="text" id="school_name" name="school_name" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   value="<?php echo htmlspecialchars($settings['school_name']); ?>">
                        </div>
                        
                        <div>
                            <label for="academic_year" class="block text-sm font-medium text-gray-700 mb-2">Academic Year</label>
                            <input type="number" id="academic_year" name="academic_year" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   value="<?php echo $settings['academic_year']; ?>">
                        </div>
                    </div>
                    
                    <div>
                        <label for="school_motto" class="block text-sm font-medium text-gray-700 mb-2">School Motto</label>
                        <input type="text" id="school_motto" name="school_motto"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               value="<?php echo htmlspecialchars($settings['school_motto']); ?>">
                    </div>
                    
                    <div>
                        <label for="contact_email" class="block text-sm font-medium text-gray-700 mb-2">Contact Email</label>
                        <input type="email" id="contact_email" name="contact_email" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               value="<?php echo htmlspecialchars($settings['contact_email']); ?>">
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="maintenance_mode" name="maintenance_mode" 
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                               <?php echo $settings['maintenance_mode_enabled'] ? 'checked' : ''; ?>>
                        <label for="maintenance_mode" class="ml-2 block text-sm text-gray-900">
                            Enable maintenance mode (blocks non-admin users)
                        </label>
                    </div>
                    
                    <div class="flex items-center justify-end">
                        <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                            <i class="fas fa-save mr-2"></i>Save General Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Email Settings -->
            <div id="email-content" class="tab-content hidden">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="email">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="smtp_server" class="block text-sm font-medium text-gray-700 mb-2">SMTP Server</label>
                            <input type="text" id="smtp_server" name="smtp_server"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   placeholder="smtp.gmail.com"
                                   value="<?php echo htmlspecialchars($settings['smtp_server']); ?>">
                        </div>
                        
                        <div>
                            <label for="smtp_port" class="block text-sm font-medium text-gray-700 mb-2">SMTP Port</label>
                            <input type="number" id="smtp_port" name="smtp_port"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   placeholder="587"
                                   value="<?php echo $settings['smtp_port']; ?>">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="smtp_username" class="block text-sm font-medium text-gray-700 mb-2">SMTP Username</label>
                            <input type="text" id="smtp_username" name="smtp_username"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   value="<?php echo htmlspecialchars($settings['smtp_username']); ?>">
                        </div>
                        
                        <div>
                            <label for="smtp_password" class="block text-sm font-medium text-gray-700 mb-2">SMTP Password</label>
                            <input type="password" id="smtp_password" name="smtp_password"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   placeholder="Leave blank to keep current password">
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-end">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-save mr-2"></i>Save Email Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- SMS Settings -->
            <div id="sms-content" class="tab-content hidden">
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="sms">
                    
                    <div>
                        <label for="sms_api_url" class="block text-sm font-medium text-gray-700 mb-2">SMS API URL</label>
                        <input type="url" id="sms_api_url" name="sms_api_url"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="https://www.sms.thepandoranetworks.com/API/send_sms/"
                               value="<?php echo htmlspecialchars($settings['sms_api_url']); ?>">
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="sms_username" class="block text-sm font-medium text-gray-700 mb-2">SMS Username</label>
                            <input type="text" id="sms_username" name="sms_username"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   value="<?php echo htmlspecialchars($settings['sms_username']); ?>">
                        </div>
                        
                        <div>
                            <label for="sms_password" class="block text-sm font-medium text-gray-700 mb-2">SMS Password</label>
                            <input type="password" id="sms_password" name="sms_password"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                   placeholder="Leave blank to keep current password">
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-end">
                        <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition duration-200">
                            <i class="fas fa-save mr-2"></i>Save SMS Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function showTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.tab-button').forEach(button => {
            button.classList.remove('active', 'border-primary-500', 'text-primary-600');
            button.classList.add('border-transparent', 'text-gray-500');
        });
        
        // Show selected tab content
        document.getElementById(tabName + '-content').classList.remove('hidden');
        
        // Add active class to selected tab
        const activeTab = document.getElementById(tabName + '-tab');
        activeTab.classList.add('active', 'border-primary-500', 'text-primary-600');
        activeTab.classList.remove('border-transparent', 'text-gray-500');
    }
</script>

<?php include '../includes/footer.php'; ?>
