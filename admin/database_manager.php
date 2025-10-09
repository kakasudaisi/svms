<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Database Manager';

$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? 'overview';
$success = '';
$error = '';

// Handle database operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = $_POST['operation'] ?? '';
    
    try {
        switch ($operation) {
            case 'create_table':
                $table_name = sanitizeInput($_POST['table_name']);
                $table_sql = $_POST['table_sql'];
                
                if (empty($table_name) || empty($table_sql)) {
                    throw new Exception('Table name and SQL are required');
                }
                
                $conn->exec($table_sql);
                $success = "Table '$table_name' created successfully";
                logActivity('TABLE_CREATED', "Table $table_name created");
                break;
                
            case 'alter_table':
                $table_name = sanitizeInput($_POST['table_name']);
                $alter_sql = $_POST['alter_sql'];
                
                if (empty($table_name) || empty($alter_sql)) {
                    throw new Exception('Table name and ALTER SQL are required');
                }
                
                $conn->exec($alter_sql);
                $success = "Table '$table_name' altered successfully";
                logActivity('TABLE_ALTERED', "Table $table_name altered");
                break;
                
            case 'drop_table':
                $table_name = sanitizeInput($_POST['table_name']);
                
                if (empty($table_name)) {
                    throw new Exception('Table name is required');
                }
                
                $conn->exec("DROP TABLE IF EXISTS `$table_name`");
                $success = "Table '$table_name' dropped successfully";
                logActivity('TABLE_DROPPED', "Table $table_name dropped");
                break;
                
            case 'execute_sql':
                $sql = $_POST['sql'];
                
                if (empty($sql)) {
                    throw new Exception('SQL query is required');
                }
                
                $result = $conn->exec($sql);
                $success = "SQL executed successfully. Affected rows: $result";
                logActivity('SQL_EXECUTED', "Custom SQL executed");
                break;
                
            case 'backup_database':
                $backup_name = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
                $backup_path = '../database/backups/' . $backup_name;
                
                // Create backups directory if it doesn't exist
                if (!is_dir('../database/backups')) {
                    mkdir('../database/backups', 0755, true);
                }
                
                // Get database name from config
                $config = include '../config/database.php';
                $db_name = 'svms'; // Default database name
                
                // Create mysqldump command
                $command = "mysqldump -u root -p $db_name > $backup_path";
                
                // Execute backup (this is a simplified version)
                $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                $backup_sql = "-- SVMS Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
                
                foreach ($tables as $table) {
                    $backup_sql .= "-- Table structure for table `$table`\n";
                    $create_table = $conn->query("SHOW CREATE TABLE `$table`")->fetch();
                    $backup_sql .= $create_table['Create Table'] . ";\n\n";
                    
                    $backup_sql .= "-- Dumping data for table `$table`\n";
                    $data = $conn->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($data)) {
                        $columns = array_keys($data[0]);
                        $backup_sql .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES\n";
                        
                        $values = [];
                        foreach ($data as $row) {
                            $row_values = [];
                            foreach ($row as $value) {
                                $row_values[] = $value === null ? 'NULL' : "'" . addslashes($value) . "'";
                            }
                            $values[] = "(" . implode(', ', $row_values) . ")";
                        }
                        $backup_sql .= implode(",\n", $values) . ";\n\n";
                    }
                }
                
                file_put_contents($backup_path, $backup_sql);
                $success = "Database backup created: $backup_name";
                logActivity('DATABASE_BACKUP', "Database backup created: $backup_name");
                break;
                
            case 'restore_database':
                $backup_file = $_POST['backup_file'];
                
                if (empty($backup_file)) {
                    throw new Exception('Backup file is required');
                }
                
                $backup_path = '../database/backups/' . $backup_file;
                
                if (!file_exists($backup_path)) {
                    throw new Exception('Backup file not found');
                }
                
                $sql = file_get_contents($backup_path);
                $statements = explode(';', $sql);
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement) && !preg_match('/^--/', $statement)) {
                        $conn->exec($statement);
                    }
                }
                
                $success = "Database restored from: $backup_file";
                logActivity('DATABASE_RESTORED', "Database restored from: $backup_file");
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get database information
$tables = [];
$table_info = [];
$backups = [];

try {
    // Get all tables
    $tables_query = "SHOW TABLES";
    $tables_result = $conn->query($tables_query);
    $tables = $tables_result->fetchAll(PDO::FETCH_COLUMN);
    
    // Get table information
    foreach ($tables as $table) {
        $info_query = "SELECT 
            TABLE_NAME,
            TABLE_ROWS,
            DATA_LENGTH,
            INDEX_LENGTH,
            CREATE_TIME,
            UPDATE_TIME
            FROM information_schema.TABLES 
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name";
        
        $stmt = $conn->prepare($info_query);
        $stmt->bindParam(':table_name', $table);
        $stmt->execute();
        $table_info[$table] = $stmt->fetch();
    }
    
    // Get available backups
    $backup_dir = '../database/backups/';
    if (is_dir($backup_dir)) {
        $backups = array_diff(scandir($backup_dir), ['.', '..']);
        $backups = array_filter($backups, function($file) {
            return pathinfo($file, PATHINFO_EXTENSION) === 'sql';
        });
        rsort($backups); // Sort by newest first
    }
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Database Manager</h1>
                <p class="text-gray-600 mt-2">Manage database structure and data</p>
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

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8 px-6" aria-label="Tabs">
                <button onclick="showTab('overview')" id="overview-tab" class="tab-button active py-4 px-1 border-b-2 border-primary-500 font-medium text-sm text-primary-600">
                    <i class="fas fa-database mr-2"></i>Overview
                </button>
                <button onclick="showTab('tables')" id="tables-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-table mr-2"></i>Tables
                </button>
                <button onclick="showTab('sql')" id="sql-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-code mr-2"></i>SQL Editor
                </button>
                <button onclick="showTab('backup')" id="backup-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-download mr-2"></i>Backup/Restore
                </button>
            </nav>
        </div>

        <div class="p-6">
            <!-- Overview Tab -->
            <div id="overview-content" class="tab-content">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Database Overview</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-blue-50 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-table text-blue-600 text-2xl mr-3"></i>
                            <div>
                                <p class="text-sm text-blue-600">Total Tables</p>
                                <p class="text-2xl font-bold text-blue-900"><?php echo count($tables); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-green-50 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-hdd text-green-600 text-2xl mr-3"></i>
                            <div>
                                <p class="text-sm text-green-600">Database Size</p>
                                <p class="text-2xl font-bold text-green-900">
                                    <?php 
                                    $total_size = 0;
                                    foreach ($table_info as $info) {
                                        $total_size += ($info['DATA_LENGTH'] + $info['INDEX_LENGTH']);
                                    }
                                    echo number_format($total_size / 1024 / 1024, 2) . ' MB';
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-purple-50 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-file-archive text-purple-600 text-2xl mr-3"></i>
                            <div>
                                <p class="text-sm text-purple-600">Backups</p>
                                <p class="text-2xl font-bold text-purple-900"><?php echo count($backups); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="font-medium text-gray-900 mb-3">Recent Database Activity</h3>
                    <div class="space-y-2">
                        <?php
                        $recent_activities = $conn->query("SELECT * FROM AuditLog WHERE action_type LIKE '%TABLE%' OR action_type LIKE '%DATABASE%' ORDER BY log_timestamp DESC LIMIT 5")->fetchAll();
                        foreach ($recent_activities as $activity): ?>
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-<?php echo strpos($activity['action_type'], 'BACKUP') !== false ? 'download' : 'edit'; ?> mr-2"></i>
                                <span><?php echo htmlspecialchars($activity['action_type']); ?></span>
                                <span class="ml-auto"><?php echo formatDate($activity['log_timestamp'], 'M j, H:i'); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Tables Tab -->
            <div id="tables-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Database Tables</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Table Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rows</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Updated</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($tables as $table): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($table); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo number_format($table_info[$table]['TABLE_ROWS']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo number_format(($table_info[$table]['DATA_LENGTH'] + $table_info[$table]['INDEX_LENGTH']) / 1024, 2); ?> KB
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $table_info[$table]['UPDATE_TIME'] ? formatDate($table_info[$table]['UPDATE_TIME'], 'M j, Y') : 'Never'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center space-x-2">
                                            <button onclick="viewTableStructure('<?php echo $table; ?>')" class="text-blue-600 hover:text-blue-900">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button onclick="editTable('<?php echo $table; ?>')" class="text-green-600 hover:text-green-900">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="dropTable('<?php echo $table; ?>')" class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SQL Editor Tab -->
            <div id="sql-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">SQL Editor</h2>
                
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="operation" value="execute_sql">
                    
                    <div>
                        <label for="sql" class="block text-sm font-medium text-gray-700 mb-2">SQL Query</label>
                        <textarea id="sql" name="sql" rows="10" required
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 font-mono text-sm"
                                  placeholder="Enter your SQL query here..."></textarea>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Use this editor to execute custom SQL queries. Be careful with destructive operations.
                        </div>
                        <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                            <i class="fas fa-play mr-2"></i>Execute Query
                        </button>
                    </div>
                </form>
            </div>

            <!-- Backup/Restore Tab -->
            <div id="backup-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Backup & Restore</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Create Backup -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Create Backup</h3>
                        <p class="text-sm text-gray-600 mb-4">Create a complete backup of your database.</p>
                        
                        <form method="POST">
                            <input type="hidden" name="operation" value="backup_database">
                            <button type="submit" class="w-full bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition duration-200">
                                <i class="fas fa-download mr-2"></i>Create Backup
                            </button>
                        </form>
                    </div>
                    
                    <!-- Restore Backup -->
                    <div class="bg-white border border-gray-200 rounded-lg p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Restore Backup</h3>
                        <p class="text-sm text-gray-600 mb-4">Restore from a previous backup.</p>
                        
                        <?php if (!empty($backups)): ?>
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="operation" value="restore_database">
                                
                                <div>
                                    <label for="backup_file" class="block text-sm font-medium text-gray-700 mb-2">Select Backup</label>
                                    <select id="backup_file" name="backup_file" required
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                        <option value="">Select a backup file</option>
                                        <?php foreach ($backups as $backup): ?>
                                            <option value="<?php echo htmlspecialchars($backup); ?>">
                                                <?php echo htmlspecialchars($backup); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <button type="submit" class="w-full bg-red-600 text-white px-4 py-3 rounded-lg hover:bg-red-700 transition duration-200"
                                        onclick="return confirm('Are you sure you want to restore this backup? This will overwrite all current data.')">
                                    <i class="fas fa-upload mr-2"></i>Restore Backup
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-sm text-gray-500">No backups available</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Available Backups -->
                <?php if (!empty($backups)): ?>
                    <div class="mt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Available Backups</h3>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="space-y-2">
                                <?php foreach ($backups as $backup): ?>
                                    <div class="flex items-center justify-between py-2">
                                        <span class="text-sm text-gray-900"><?php echo htmlspecialchars($backup); ?></span>
                                        <span class="text-xs text-gray-500">
                                            <?php echo date('M j, Y H:i', filemtime('../database/backups/' . $backup)); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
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

    function viewTableStructure(tableName) {
        // Open modal or new page to show table structure
        window.open(`table_structure.php?table=${tableName}`, '_blank');
    }

    function editTable(tableName) {
        // Open modal or new page to edit table
        window.open(`table_editor.php?table=${tableName}`, '_blank');
    }

    function dropTable(tableName) {
        if (confirm(`Are you sure you want to drop the table '${tableName}'? This action cannot be undone.`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="drop_table">
                <input type="hidden" name="table_name" value="${tableName}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
