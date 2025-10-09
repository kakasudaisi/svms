<?php
/**
 * SVMS Installation Script
 * This script will help you set up the Student Vote Management System
 */

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    die('PHP 7.4 or higher is required. Current version: ' . PHP_VERSION);
}

// Check if already installed
if (file_exists('config/installed.lock')) {
    die('SVMS is already installed. Delete config/installed.lock to reinstall.');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        // Database configuration
        $host = $_POST['db_host'] ?? 'localhost';
        $dbname = $_POST['db_name'] ?? 'svms';
        $username = $_POST['db_user'] ?? 'root';
        $password = $_POST['db_pass'] ?? '';
        
        try {
            $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbname`");
            
            // Read and execute schema
            $schema = file_get_contents('database/schema.sql');
            $statements = explode(';', $schema);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            // Update database configuration
            $config_content = "<?php
class Database {
    private \$host = '$host';
    private \$db_name = '$dbname';
    private \$username = '$username';
    private \$password = '$password';
    private \$conn;

    public function getConnection() {
        \$this->conn = null;
        
        try {
            \$this->conn = new PDO(
                \"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name,
                \$this->username,
                \$this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8\"
                )
            );
        } catch(PDOException \$exception) {
            echo \"Connection error: \" . \$exception->getMessage();
        }
        
        return \$this->conn;
    }
}
?>";
            
            file_put_contents('config/database.php', $config_content);
            
            header('Location: install.php?step=3');
            exit();
            
        } catch (Exception $e) {
            $error = 'Database connection failed: ' . $e->getMessage();
        }
    } elseif ($step == 3) {
        // Admin account setup
        $admin_id = $_POST['admin_id'] ?? '';
        $admin_password = $_POST['admin_password'] ?? '';
        $admin_email = $_POST['admin_email'] ?? '';
        $admin_name = $_POST['admin_name'] ?? '';
        
        if (empty($admin_id) || empty($admin_password) || empty($admin_email) || empty($admin_name)) {
            $error = 'Please fill in all fields';
        } else {
            try {
                require_once 'config/database.php';
                $db = new Database();
                $conn = $db->getConnection();
                
                // Hash password
                $password_hash = password_hash($admin_password, PASSWORD_BCRYPT);
                
                // Create admin user
                $query = "INSERT INTO Users (user_id, password_hash, user_role) VALUES (:user_id, :password_hash, 'ADMIN')";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':user_id', $admin_id);
                $stmt->bindParam(':password_hash', $password_hash);
                $stmt->execute();
                
                // Create admin staff profile
                $name_parts = explode(' ', $admin_name, 2);
                $first_name = $name_parts[0];
                $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
                
                $query = "INSERT INTO Staff (staff_id, first_name, last_name, email) VALUES (:staff_id, :first_name, :last_name, :email)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':staff_id', $admin_id);
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':email', $admin_email);
                $stmt->execute();
                
                // Create installation lock file
                file_put_contents('config/installed.lock', date('Y-m-d H:i:s'));
                
                header('Location: install.php?step=4');
                exit();
                
            } catch (Exception $e) {
                $error = 'Failed to create admin account: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SVMS Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <!-- Header -->
                <div class="text-center mb-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-full mb-4">
                        <i class="fas fa-vote-yea text-white text-2xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-900">SVMS Installation</h1>
                    <p class="text-gray-600 mt-2">Student Vote Management System</p>
                </div>

                <!-- Progress Steps -->
                <div class="flex items-center justify-center mb-8">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium <?php echo $step >= 1 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'; ?>">
                                1
                            </div>
                            <span class="ml-2 text-sm <?php echo $step >= 1 ? 'text-blue-600' : 'text-gray-500'; ?>">Welcome</span>
                        </div>
                        <div class="w-8 h-0.5 <?php echo $step >= 2 ? 'bg-blue-600' : 'bg-gray-200'; ?>"></div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium <?php echo $step >= 2 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'; ?>">
                                2
                            </div>
                            <span class="ml-2 text-sm <?php echo $step >= 2 ? 'text-blue-600' : 'text-gray-500'; ?>">Database</span>
                        </div>
                        <div class="w-8 h-0.5 <?php echo $step >= 3 ? 'bg-blue-600' : 'bg-gray-200'; ?>"></div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium <?php echo $step >= 3 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'; ?>">
                                3
                            </div>
                            <span class="ml-2 text-sm <?php echo $step >= 3 ? 'text-blue-600' : 'text-gray-500'; ?>">Admin</span>
                        </div>
                        <div class="w-8 h-0.5 <?php echo $step >= 4 ? 'bg-blue-600' : 'bg-gray-200'; ?>"></div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium <?php echo $step >= 4 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'; ?>">
                                4
                            </div>
                            <span class="ml-2 text-sm <?php echo $step >= 4 ? 'text-blue-600' : 'text-gray-500'; ?>">Complete</span>
                        </div>
                    </div>
                </div>

                <!-- Error Message -->
                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <?php echo $error; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Step Content -->
                <?php if ($step == 1): ?>
                    <!-- Welcome Step -->
                    <div class="text-center">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Welcome to SVMS Installation</h2>
                        <p class="text-gray-600 mb-6">
                            This wizard will help you set up your Student Vote Management System.
                        </p>
                        
                        <div class="bg-blue-50 rounded-lg p-4 mb-6 text-left">
                            <h3 class="font-medium text-blue-900 mb-2">System Requirements:</h3>
                            <ul class="text-sm text-blue-800 space-y-1">
                                <li>✓ PHP 7.4 or higher (Current: <?php echo PHP_VERSION; ?>)</li>
                                <li>✓ MySQL 5.7 or higher</li>
                                <li>✓ Web server (Apache/Nginx)</li>
                                <li>✓ Composer (for dependencies)</li>
                            </ul>
                        </div>
                        
                        <a href="?step=2" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-arrow-right mr-2"></i>Start Installation
                        </a>
                    </div>

                <?php elseif ($step == 2): ?>
                    <!-- Database Configuration -->
                    <form method="POST" class="space-y-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Database Configuration</h2>
                        
                        <div>
                            <label for="db_host" class="block text-sm font-medium text-gray-700 mb-2">Database Host</label>
                            <input type="text" id="db_host" name="db_host" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   value="localhost">
                        </div>
                        
                        <div>
                            <label for="db_name" class="block text-sm font-medium text-gray-700 mb-2">Database Name</label>
                            <input type="text" id="db_name" name="db_name" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   value="svms">
                        </div>
                        
                        <div>
                            <label for="db_user" class="block text-sm font-medium text-gray-700 mb-2">Database Username</label>
                            <input type="text" id="db_user" name="db_user" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   value="root">
                        </div>
                        
                        <div>
                            <label for="db_pass" class="block text-sm font-medium text-gray-700 mb-2">Database Password</label>
                            <input type="password" id="db_pass" name="db_pass"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <a href="?step=1" class="text-gray-600 hover:text-gray-800">
                                <i class="fas fa-arrow-left mr-1"></i>Back
                            </a>
                            <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                                <i class="fas fa-database mr-2"></i>Test & Create Database
                            </button>
                        </div>
                    </form>

                <?php elseif ($step == 3): ?>
                    <!-- Admin Account Setup -->
                    <form method="POST" class="space-y-6">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Create Admin Account</h2>
                        
                        <div>
                            <label for="admin_id" class="block text-sm font-medium text-gray-700 mb-2">Admin ID</label>
                            <input type="text" id="admin_id" name="admin_id" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="e.g., ADMIN001">
                        </div>
                        
                        <div>
                            <label for="admin_name" class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <input type="text" id="admin_name" name="admin_name" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="e.g., John Doe">
                        </div>
                        
                        <div>
                            <label for="admin_email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <input type="email" id="admin_email" name="admin_email" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="admin@school.edu">
                        </div>
                        
                        <div>
                            <label for="admin_password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <input type="password" id="admin_password" name="admin_password" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Enter a strong password">
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <a href="?step=2" class="text-gray-600 hover:text-gray-800">
                                <i class="fas fa-arrow-left mr-1"></i>Back
                            </a>
                            <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                                <i class="fas fa-user-shield mr-2"></i>Create Admin Account
                            </button>
                        </div>
                    </form>

                <?php elseif ($step == 4): ?>
                    <!-- Installation Complete -->
                    <div class="text-center">
                        <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6">
                            <i class="fas fa-check text-green-600 text-3xl"></i>
                        </div>
                        
                        <h2 class="text-2xl font-bold text-gray-900 mb-4">Installation Complete!</h2>
                        <p class="text-gray-600 mb-6">
                            Your Student Vote Management System has been successfully installed.
                        </p>
                        
                        <div class="bg-green-50 rounded-lg p-4 mb-6 text-left">
                            <h3 class="font-medium text-green-900 mb-2">Next Steps:</h3>
                            <ul class="text-sm text-green-800 space-y-1">
                                <li>1. Delete the install.php file for security</li>
                                <li>2. Configure email settings in admin panel</li>
                                <li>3. Set up SMS API credentials</li>
                                <li>4. Add your school's organizational structure</li>
                                <li>5. Import student data</li>
                            </ul>
                        </div>
                        
                        <div class="space-y-3">
                            <a href="login.php" class="w-full bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200 inline-block">
                                <i class="fas fa-sign-in-alt mr-2"></i>Login to Admin Panel
                            </a>
                            <a href="README.md" class="w-full bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition duration-200 inline-block">
                                <i class="fas fa-book mr-2"></i>View Documentation
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
