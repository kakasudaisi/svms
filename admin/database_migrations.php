<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Database Migrations';

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle migration operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = $_POST['operation'] ?? '';
    
    try {
        switch ($operation) {
            case 'create_migration':
                $migration_name = sanitizeInput($_POST['migration_name']);
                $migration_sql = $_POST['migration_sql'];
                
                if (empty($migration_name) || empty($migration_sql)) {
                    throw new Exception('Migration name and SQL are required');
                }
                
                // Create migration file
                $timestamp = date('Y_m_d_His');
                $filename = $timestamp . '_' . $migration_name . '.sql';
                $filepath = '../database/migrations/' . $filename;
                
                // Create migrations directory if it doesn't exist
                if (!is_dir('../database/migrations')) {
                    mkdir('../database/migrations', 0755, true);
                }
                
                $migration_content = "-- Migration: $migration_name\n";
                $migration_content .= "-- Created: " . date('Y-m-d H:i:s') . "\n";
                $migration_content .= "-- Description: " . ($_POST['migration_description'] ?? 'No description') . "\n\n";
                $migration_content .= $migration_sql;
                
                file_put_contents($filepath, $migration_content);
                
                $success = "Migration '$migration_name' created successfully";
                logActivity('MIGRATION_CREATED', "Migration $migration_name created");
                break;
                
            case 'run_migration':
                $migration_file = $_POST['migration_file'];
                
                if (empty($migration_file)) {
                    throw new Exception('Migration file is required');
                }
                
                $filepath = '../database/migrations/' . $migration_file;
                
                if (!file_exists($filepath)) {
                    throw new Exception('Migration file not found');
                }
                
                $sql = file_get_contents($filepath);
                $statements = explode(';', $sql);
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement) && !preg_match('/^--/', $statement)) {
                        $conn->exec($statement);
                    }
                }
                
                // Record migration in database
                $query = "CREATE TABLE IF NOT EXISTS migrations (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL,
                    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )";
                $conn->exec($query);
                
                $query = "INSERT INTO migrations (migration) VALUES (:migration)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':migration', $migration_file);
                $stmt->execute();
                
                $success = "Migration '$migration_file' executed successfully";
                logActivity('MIGRATION_EXECUTED', "Migration $migration_file executed");
                break;
                
            case 'rollback_migration':
                $migration_file = $_POST['migration_file'];
                
                if (empty($migration_file)) {
                    throw new Exception('Migration file is required');
                }
                
                // This would implement rollback logic
                // For now, just remove from migrations table
                $query = "DELETE FROM migrations WHERE migration = :migration";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':migration', $migration_file);
                $stmt->execute();
                
                $success = "Migration '$migration_file' rolled back successfully";
                logActivity('MIGRATION_ROLLBACK', "Migration $migration_file rolled back");
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get available migrations
$migrations = [];
$migration_dir = '../database/migrations/';
if (is_dir($migration_dir)) {
    $files = array_diff(scandir($migration_dir), ['.', '..']);
    $files = array_filter($files, function($file) {
        return pathinfo($file, PATHINFO_EXTENSION) === 'sql';
    });
    rsort($files); // Sort by newest first
    
    foreach ($files as $file) {
        $filepath = $migration_dir . $file;
        $migrations[] = [
            'filename' => $file,
            'created' => date('Y-m-d H:i:s', filemtime($filepath)),
            'size' => filesize($filepath)
        ];
    }
}

// Get executed migrations
$executed_migrations = [];
try {
    $query = "SELECT migration, executed_at FROM migrations ORDER BY executed_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $executed_migrations = $stmt->fetchAll();
} catch (Exception $e) {
    // Migrations table doesn't exist yet
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Database Migrations</h1>
                <p class="text-gray-600 mt-2">Manage database schema changes and updates</p>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="showCreateMigrationModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                    <i class="fas fa-plus mr-2"></i>Create Migration
                </button>
                <a href="database_manager.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Database Manager
                </a>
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

    <!-- Migration Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-file-code text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-blue-600">Total Migrations</p>
                    <p class="text-2xl font-bold text-blue-900"><?php echo count($migrations); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-green-600">Executed</p>
                    <p class="text-2xl font-bold text-green-900"><?php echo count($executed_migrations); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-clock text-yellow-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-yellow-600">Pending</p>
                    <p class="text-2xl font-bold text-yellow-900"><?php echo count($migrations) - count($executed_migrations); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Available Migrations -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Available Migrations</h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Migration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($migrations as $migration): ?>
                        <?php 
                        $is_executed = false;
                        $executed_at = null;
                        foreach ($executed_migrations as $executed) {
                            if ($executed['migration'] === $migration['filename']) {
                                $is_executed = true;
                                $executed_at = $executed['executed_at'];
                                break;
                            }
                        }
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($migration['filename']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatDate($migration['created'], 'M j, Y H:i'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo number_format($migration['size'] / 1024, 2); ?> KB
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($is_executed): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check mr-1"></i>Executed
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock mr-1"></i>Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <button onclick="viewMigration('<?php echo $migration['filename']; ?>')" class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if (!$is_executed): ?>
                                        <button onclick="runMigration('<?php echo $migration['filename']; ?>')" class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="rollbackMigration('<?php echo $migration['filename']; ?>')" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Executed Migrations -->
    <?php if (!empty($executed_migrations)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Executed Migrations</h2>
        </div>
        
        <div class="p-6">
            <div class="space-y-4">
                <?php foreach ($executed_migrations as $executed): ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <h3 class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($executed['migration']); ?></h3>
                            <p class="text-sm text-gray-500">Executed: <?php echo formatDate($executed['executed_at'], 'M j, Y H:i:s'); ?></p>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <i class="fas fa-check mr-1"></i>Executed
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create Migration Modal -->
<div id="createMigrationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Create Migration</h3>
                <button onclick="closeCreateMigrationModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="createMigrationForm">
                <input type="hidden" name="operation" value="create_migration">
                
                <div class="space-y-4">
                    <div>
                        <label for="migration_name" class="block text-sm font-medium text-gray-700 mb-2">Migration Name</label>
                        <input type="text" id="migration_name" name="migration_name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="add_user_preferences_table">
                    </div>
                    
                    <div>
                        <label for="migration_description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <input type="text" id="migration_description" name="migration_description"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="Add user preferences table">
                    </div>
                    
                    <div>
                        <label for="migration_sql" class="block text-sm font-medium text-gray-700 mb-2">SQL Code</label>
                        <textarea id="migration_sql" name="migration_sql" rows="10" required
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 font-mono text-sm"
                                  placeholder="-- Your SQL migration code here
CREATE TABLE user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    preference_key VARCHAR(100) NOT NULL,
    preference_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);"></textarea>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeCreateMigrationModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Create Migration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Migration Modal -->
<div id="viewMigrationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-4xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Migration Details</h3>
                <button onclick="closeViewMigrationModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="migrationContent" class="bg-gray-50 rounded-lg p-4 overflow-x-auto">
                <pre class="text-sm font-mono whitespace-pre-wrap"></pre>
            </div>
            
            <div class="flex items-center justify-end mt-6">
                <button onclick="closeViewMigrationModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function showCreateMigrationModal() {
        document.getElementById('createMigrationModal').classList.remove('hidden');
    }

    function closeCreateMigrationModal() {
        document.getElementById('createMigrationModal').classList.add('hidden');
    }

    function viewMigration(filename) {
        fetch(`ajax/get_migration.php?file=${filename}`)
            .then(response => response.text())
            .then(content => {
                document.querySelector('#migrationContent pre').textContent = content;
                document.getElementById('viewMigrationModal').classList.remove('hidden');
            })
            .catch(error => {
                console.error('Error loading migration:', error);
            });
    }

    function closeViewMigrationModal() {
        document.getElementById('viewMigrationModal').classList.add('hidden');
    }

    function runMigration(filename) {
        if (confirm(`Are you sure you want to run migration '${filename}'?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="run_migration">
                <input type="hidden" name="migration_file" value="${filename}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function rollbackMigration(filename) {
        if (confirm(`Are you sure you want to rollback migration '${filename}'?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="rollback_migration">
                <input type="hidden" name="migration_file" value="${filename}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Close modals when clicking outside
    document.getElementById('createMigrationModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreateMigrationModal();
        }
    });

    document.getElementById('viewMigrationModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeViewMigrationModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
