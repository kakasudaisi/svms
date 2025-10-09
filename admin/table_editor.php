<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Table Editor';

$table_name = $_GET['table'] ?? '';
if (empty($table_name)) {
    header('Location: database_manager.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = $_POST['operation'] ?? '';
    
    try {
        switch ($operation) {
            case 'add_column':
                $column_name = sanitizeInput($_POST['column_name']);
                $column_type = sanitizeInput($_POST['column_type']);
                $column_null = $_POST['column_null'] === 'YES' ? 'NULL' : 'NOT NULL';
                $column_default = $_POST['column_default'] ?: '';
                $column_extra = $_POST['column_extra'] ?: '';
                
                $sql = "ALTER TABLE `$table_name` ADD COLUMN `$column_name` $column_type $column_null";
                if ($column_default) {
                    $sql .= " DEFAULT '$column_default'";
                }
                if ($column_extra) {
                    $sql .= " $column_extra";
                }
                
                $conn->exec($sql);
                $success = "Column '$column_name' added successfully";
                logActivity('COLUMN_ADDED', "Column $column_name added to table $table_name");
                break;
                
            case 'modify_column':
                $column_name = sanitizeInput($_POST['column_name']);
                $column_type = sanitizeInput($_POST['column_type']);
                $column_null = $_POST['column_null'] === 'YES' ? 'NULL' : 'NOT NULL';
                $column_default = $_POST['column_default'] ?: '';
                $column_extra = $_POST['column_extra'] ?: '';
                
                $sql = "ALTER TABLE `$table_name` MODIFY COLUMN `$column_name` $column_type $column_null";
                if ($column_default) {
                    $sql .= " DEFAULT '$column_default'";
                }
                if ($column_extra) {
                    $sql .= " $column_extra";
                }
                
                $conn->exec($sql);
                $success = "Column '$column_name' modified successfully";
                logActivity('COLUMN_MODIFIED', "Column $column_name modified in table $table_name");
                break;
                
            case 'drop_column':
                $column_name = sanitizeInput($_POST['column_name']);
                
                $conn->exec("ALTER TABLE `$table_name` DROP COLUMN `$column_name`");
                $success = "Column '$column_name' dropped successfully";
                logActivity('COLUMN_DROPPED', "Column $column_name dropped from table $table_name");
                break;
                
            case 'add_index':
                $index_name = sanitizeInput($_POST['index_name']);
                $index_columns = sanitizeInput($_POST['index_columns']);
                $index_type = $_POST['index_type'];
                $index_unique = $_POST['index_unique'] === '1' ? 'UNIQUE' : '';
                
                $sql = "ALTER TABLE `$table_name` ADD $index_unique INDEX `$index_name` ($index_columns)";
                $conn->exec($sql);
                $success = "Index '$index_name' added successfully";
                logActivity('INDEX_ADDED', "Index $index_name added to table $table_name");
                break;
                
            case 'drop_index':
                $index_name = sanitizeInput($_POST['index_name']);
                
                $conn->exec("ALTER TABLE `$table_name` DROP INDEX `$index_name`");
                $success = "Index '$index_name' dropped successfully";
                logActivity('INDEX_DROPPED', "Index $index_name dropped from table $table_name");
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get current table structure
$columns_query = "DESCRIBE `$table_name`";
$columns_result = $conn->query($columns_query);
$columns = $columns_result->fetchAll();

$indexes_query = "SHOW INDEX FROM `$table_name`";
$indexes_result = $conn->query($indexes_query);
$indexes = $indexes_result->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Table Editor: <?php echo htmlspecialchars($table_name); ?></h1>
                <p class="text-gray-600 mt-2">Modify table structure and indexes</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="table_structure.php?table=<?php echo $table_name; ?>" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-eye mr-2"></i>View Structure
                </a>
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

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8 px-6" aria-label="Tabs">
                <button onclick="showTab('columns')" id="columns-tab" class="tab-button active py-4 px-1 border-b-2 border-primary-500 font-medium text-sm text-primary-600">
                    <i class="fas fa-columns mr-2"></i>Columns
                </button>
                <button onclick="showTab('indexes')" id="indexes-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-key mr-2"></i>Indexes
                </button>
                <button onclick="showTab('sql')" id="sql-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-code mr-2"></i>SQL Editor
                </button>
            </nav>
        </div>

        <div class="p-6">
            <!-- Columns Tab -->
            <div id="columns-content" class="tab-content">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Table Columns</h2>
                    <button onclick="showAddColumnModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add Column
                    </button>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Column</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Null</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Key</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Default</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Extra</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($columns as $column): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($column['Field']); ?></span>
                                            <?php if ($column['Key'] === 'PRI'): ?>
                                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    PK
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-mono">
                                        <?php echo htmlspecialchars($column['Type']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            <?php echo $column['Null'] === 'YES' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $column['Null']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($column['Key']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $column['Default'] ? htmlspecialchars($column['Default']) : 'NULL'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($column['Extra']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center space-x-2">
                                            <button onclick="editColumn('<?php echo $column['Field']; ?>')" class="text-blue-600 hover:text-blue-900">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="dropColumn('<?php echo $column['Field']; ?>')" class="text-red-600 hover:text-red-900">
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

            <!-- Indexes Tab -->
            <div id="indexes-content" class="tab-content hidden">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Table Indexes</h2>
                    <button onclick="showAddIndexModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add Index
                    </button>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Index Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Column</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unique</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($indexes as $index): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($index['Key_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($index['Column_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($index['Index_type']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            <?php echo $index['Non_unique'] == 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo $index['Non_unique'] == 0 ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="dropIndex('<?php echo $index['Key_name']; ?>')" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
                            Use this editor to execute custom SQL queries for table modifications.
                        </div>
                        <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                            <i class="fas fa-play mr-2"></i>Execute Query
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Column Modal -->
<div id="addColumnModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Add Column</h3>
                <button onclick="closeAddColumnModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="addColumnForm">
                <input type="hidden" name="operation" value="add_column">
                
                <div class="space-y-4">
                    <div>
                        <label for="column_name" class="block text-sm font-medium text-gray-700 mb-2">Column Name</label>
                        <input type="text" id="column_name" name="column_name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="column_type" class="block text-sm font-medium text-gray-700 mb-2">Column Type</label>
                        <select id="column_type" name="column_type" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="">Select Type</option>
                            <option value="VARCHAR(255)">VARCHAR(255)</option>
                            <option value="TEXT">TEXT</option>
                            <option value="INT">INT</option>
                            <option value="BIGINT">BIGINT</option>
                            <option value="DECIMAL(10,2)">DECIMAL(10,2)</option>
                            <option value="DATETIME">DATETIME</option>
                            <option value="DATE">DATE</option>
                            <option value="BOOLEAN">BOOLEAN</option>
                            <option value="ENUM('value1','value2')">ENUM</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="column_null" class="block text-sm font-medium text-gray-700 mb-2">Allow NULL</label>
                        <select id="column_null" name="column_null" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="NO">NO</option>
                            <option value="YES">YES</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="column_default" class="block text-sm font-medium text-gray-700 mb-2">Default Value</label>
                        <input type="text" id="column_default" name="column_default"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="column_extra" class="block text-sm font-medium text-gray-700 mb-2">Extra</label>
                        <select id="column_extra" name="column_extra"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="">None</option>
                            <option value="AUTO_INCREMENT">AUTO_INCREMENT</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeAddColumnModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Add Column
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Index Modal -->
<div id="addIndexModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Add Index</h3>
                <button onclick="closeAddIndexModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="addIndexForm">
                <input type="hidden" name="operation" value="add_index">
                
                <div class="space-y-4">
                    <div>
                        <label for="index_name" class="block text-sm font-medium text-gray-700 mb-2">Index Name</label>
                        <input type="text" id="index_name" name="index_name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="index_columns" class="block text-sm font-medium text-gray-700 mb-2">Columns</label>
                        <input type="text" id="index_columns" name="index_columns" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="column1, column2">
                    </div>
                    
                    <div>
                        <label for="index_type" class="block text-sm font-medium text-gray-700 mb-2">Index Type</label>
                        <select id="index_type" name="index_type" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="BTREE">BTREE</option>
                            <option value="HASH">HASH</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" id="index_unique" name="index_unique" value="1"
                                   class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700">Unique Index</span>
                        </label>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeAddIndexModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Add Index
                    </button>
                </div>
            </form>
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

    function showAddColumnModal() {
        document.getElementById('addColumnModal').classList.remove('hidden');
    }

    function closeAddColumnModal() {
        document.getElementById('addColumnModal').classList.add('hidden');
    }

    function showAddIndexModal() {
        document.getElementById('addIndexModal').classList.remove('hidden');
    }

    function closeAddIndexModal() {
        document.getElementById('addIndexModal').classList.add('hidden');
    }

    function editColumn(columnName) {
        const newType = prompt(`Enter new type for column '${columnName}':`);
        if (newType) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="modify_column">
                <input type="hidden" name="column_name" value="${columnName}">
                <input type="hidden" name="column_type" value="${newType}">
                <input type="hidden" name="column_null" value="YES">
                <input type="hidden" name="column_default" value="">
                <input type="hidden" name="column_extra" value="">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function dropColumn(columnName) {
        if (confirm(`Are you sure you want to drop column '${columnName}'?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="drop_column">
                <input type="hidden" name="column_name" value="${columnName}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function dropIndex(indexName) {
        if (confirm(`Are you sure you want to drop index '${indexName}'?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="drop_index">
                <input type="hidden" name="index_name" value="${indexName}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Close modals when clicking outside
    document.getElementById('addColumnModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeAddColumnModal();
        }
    });

    document.getElementById('addIndexModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeAddIndexModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
