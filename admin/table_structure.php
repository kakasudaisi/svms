<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Table Structure';

$table_name = $_GET['table'] ?? '';
if (empty($table_name)) {
    header('Location: database_manager.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get table structure
$columns_query = "DESCRIBE `$table_name`";
$columns_result = $conn->query($columns_query);
$columns = $columns_result->fetchAll();

// Get table indexes
$indexes_query = "SHOW INDEX FROM `$table_name`";
$indexes_result = $conn->query($indexes_query);
$indexes = $indexes_result->fetchAll();

// Get table constraints
$constraints_query = "SELECT 
    CONSTRAINT_NAME,
    CONSTRAINT_TYPE,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = :table_name";
$constraints_stmt = $conn->prepare($constraints_query);
$constraints_stmt->bindParam(':table_name', $table_name);
$constraints_stmt->execute();
$constraints = $constraints_stmt->fetchAll();

// Get table creation SQL
$create_query = "SHOW CREATE TABLE `$table_name`";
$create_result = $conn->query($create_query);
$create_sql = $create_result->fetch()['Create Table'];

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Table Structure: <?php echo htmlspecialchars($table_name); ?></h1>
                <p class="text-gray-600 mt-2">View and analyze table structure</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="database_manager.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Database Manager
                </a>
                <button onclick="exportTableStructure()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition duration-200">
                    <i class="fas fa-download mr-2"></i>Export Structure
                </button>
            </div>
        </div>
    </div>

    <!-- Table Information -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Basic Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Table Name:</span>
                    <span class="font-medium"><?php echo htmlspecialchars($table_name); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Columns:</span>
                    <span class="font-medium"><?php echo count($columns); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Indexes:</span>
                    <span class="font-medium"><?php echo count($indexes); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Constraints:</span>
                    <span class="font-medium"><?php echo count($constraints); ?></span>
                </div>
            </div>
        </div>

        <!-- Column Summary -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Column Summary</h3>
            <div class="space-y-2">
                <?php
                $primary_keys = 0;
                $nullable_columns = 0;
                $auto_increment = 0;
                
                foreach ($columns as $column) {
                    if ($column['Key'] === 'PRI') $primary_keys++;
                    if ($column['Null'] === 'YES') $nullable_columns++;
                    if (strpos($column['Extra'], 'auto_increment') !== false) $auto_increment++;
                }
                ?>
                <div class="flex justify-between">
                    <span class="text-gray-600">Primary Keys:</span>
                    <span class="font-medium"><?php echo $primary_keys; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Nullable:</span>
                    <span class="font-medium"><?php echo $nullable_columns; ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Auto Increment:</span>
                    <span class="font-medium"><?php echo $auto_increment; ?></span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
            <div class="space-y-2">
                <button onclick="addColumn()" class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200 text-sm">
                    <i class="fas fa-plus mr-2"></i>Add Column
                </button>
                <button onclick="modifyTable()" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200 text-sm">
                    <i class="fas fa-edit mr-2"></i>Modify Table
                </button>
                <button onclick="viewData()" class="w-full bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition duration-200 text-sm">
                    <i class="fas fa-table mr-2"></i>View Data
                </button>
            </div>
        </div>
    </div>

    <!-- Columns Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Columns</h2>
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

    <!-- Indexes -->
    <?php if (!empty($indexes)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Indexes</h2>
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
    <?php endif; ?>

    <!-- Constraints -->
    <?php if (!empty($constraints)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Constraints</h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Constraint Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Column</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">References</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($constraints as $constraint): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($constraint['CONSTRAINT_NAME']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($constraint['CONSTRAINT_TYPE']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($constraint['COLUMN_NAME']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php 
                                if ($constraint['REFERENCED_TABLE_NAME']) {
                                    echo htmlspecialchars($constraint['REFERENCED_TABLE_NAME'] . '.' . $constraint['REFERENCED_COLUMN_NAME']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="dropConstraint('<?php echo $constraint['CONSTRAINT_NAME']; ?>')" class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Create Table SQL -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Create Table SQL</h2>
                <button onclick="copyToClipboard('create-sql')" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-copy mr-2"></i>Copy SQL
                </button>
            </div>
        </div>
        
        <div class="p-6">
            <pre id="create-sql" class="bg-gray-50 rounded-lg p-4 overflow-x-auto text-sm font-mono"><?php echo htmlspecialchars($create_sql); ?></pre>
        </div>
    </div>
</div>

<script>
    function exportTableStructure() {
        const tableName = '<?php echo $table_name; ?>';
        const sql = document.getElementById('create-sql').textContent;
        
        const blob = new Blob([sql], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${tableName}_structure.sql`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    function copyToClipboard(elementId) {
        const element = document.getElementById(elementId);
        const text = element.textContent;
        
        navigator.clipboard.writeText(text).then(function() {
            showNotification('SQL copied to clipboard', 'success');
        }, function(err) {
            console.error('Could not copy text: ', err);
        });
    }

    function addColumn() {
        const tableName = '<?php echo $table_name; ?>';
        const columnName = prompt('Enter column name:');
        if (columnName) {
            const columnType = prompt('Enter column type (e.g., VARCHAR(255), INT, TEXT):');
            if (columnType) {
                const sql = `ALTER TABLE \`${tableName}\` ADD COLUMN \`${columnName}\` ${columnType}`;
                executeSQL(sql);
            }
        }
    }

    function editColumn(columnName) {
        const tableName = '<?php echo $table_name; ?>';
        const newType = prompt(`Enter new type for column '${columnName}':`);
        if (newType) {
            const sql = `ALTER TABLE \`${tableName}\` MODIFY COLUMN \`${columnName}\` ${newType}`;
            executeSQL(sql);
        }
    }

    function dropColumn(columnName) {
        if (confirm(`Are you sure you want to drop column '${columnName}'?`)) {
            const tableName = '<?php echo $table_name; ?>';
            const sql = `ALTER TABLE \`${tableName}\` DROP COLUMN \`${columnName}\``;
            executeSQL(sql);
        }
    }

    function dropIndex(indexName) {
        if (confirm(`Are you sure you want to drop index '${indexName}'?`)) {
            const tableName = '<?php echo $table_name; ?>';
            const sql = `ALTER TABLE \`${tableName}\` DROP INDEX \`${indexName}\``;
            executeSQL(sql);
        }
    }

    function dropConstraint(constraintName) {
        if (confirm(`Are you sure you want to drop constraint '${constraintName}'?`)) {
            const tableName = '<?php echo $table_name; ?>';
            const sql = `ALTER TABLE \`${tableName}\` DROP CONSTRAINT \`${constraintName}\``;
            executeSQL(sql);
        }
    }

    function modifyTable() {
        window.open(`table_editor.php?table=<?php echo $table_name; ?>`, '_blank');
    }

    function viewData() {
        window.open(`table_data.php?table=<?php echo $table_name; ?>`, '_blank');
    }

    function executeSQL(sql) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'database_manager.php';
        form.innerHTML = `
            <input type="hidden" name="operation" value="execute_sql">
            <input type="hidden" name="sql" value="${sql}">
        `;
        document.body.appendChild(form);
        form.submit();
    }

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        }`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-${type === 'success' ? 'check' : 'times'}-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(function() {
            notification.style.transition = 'opacity 0.5s ease-out';
            notification.style.opacity = '0';
            setTimeout(function() {
                notification.remove();
            }, 500);
        }, 3000);
    }
</script>

<?php include '../includes/footer.php'; ?>
