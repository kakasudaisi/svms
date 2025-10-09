<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Database Analyzer';

$db = new Database();
$conn = $db->getConnection();

// Get database statistics
$stats = [];

try {
    // Database size
    $size_query = "SELECT 
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS db_size_mb,
        ROUND(SUM(data_length) / 1024 / 1024, 2) AS data_size_mb,
        ROUND(SUM(index_length) / 1024 / 1024, 2) AS index_size_mb
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()";
    $size_result = $conn->query($size_query);
    $stats['size'] = $size_result->fetch();

    // Table statistics
    $tables_query = "SELECT 
        table_name,
        table_rows,
        ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb,
        ROUND(data_length / 1024 / 1024, 2) AS data_mb,
        ROUND(index_length / 1024 / 1024, 2) AS index_mb,
        create_time,
        update_time
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()
        ORDER BY (data_length + index_length) DESC";
    $tables_result = $conn->query($tables_query);
    $stats['tables'] = $tables_result->fetchAll();

    // Index statistics
    $indexes_query = "SELECT 
        table_name,
        index_name,
        column_name,
        seq_in_index,
        cardinality,
        index_type,
        non_unique
        FROM information_schema.statistics 
        WHERE table_schema = DATABASE()
        ORDER BY table_name, index_name, seq_in_index";
    $indexes_result = $conn->query($indexes_query);
    $stats['indexes'] = $indexes_result->fetchAll();

    // Column statistics
    $columns_query = "SELECT 
        table_name,
        column_name,
        data_type,
        is_nullable,
        column_default,
        character_maximum_length,
        numeric_precision,
        numeric_scale
        FROM information_schema.columns 
        WHERE table_schema = DATABASE()
        ORDER BY table_name, ordinal_position";
    $columns_result = $conn->query($columns_query);
    $stats['columns'] = $columns_result->fetchAll();

    // Foreign key statistics
    $fkeys_query = "SELECT 
        table_name,
        column_name,
        referenced_table_name,
        referenced_column_name,
        constraint_name
        FROM information_schema.key_column_usage 
        WHERE table_schema = DATABASE() 
        AND referenced_table_name IS NOT NULL
        ORDER BY table_name";
    $fkeys_result = $conn->query($fkeys_query);
    $stats['foreign_keys'] = $fkeys_result->fetchAll();

    // Performance statistics
    $performance_query = "SHOW STATUS LIKE 'Innodb%'";
    $performance_result = $conn->query($performance_query);
    $stats['performance'] = $performance_result->fetchAll();

} catch (Exception $e) {
    $error = "Database analysis error: " . $e->getMessage();
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Database Analyzer</h1>
                <p class="text-gray-600 mt-2">Analyze database performance and structure</p>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="refreshAnalysis()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-sync mr-2"></i>Refresh Analysis
                </button>
                <a href="database_manager.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Database Manager
                </a>
            </div>
        </div>
    </div>

    <!-- Database Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-database text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-blue-600">Total Size</p>
                    <p class="text-2xl font-bold text-blue-900"><?php echo $stats['size']['db_size_mb']; ?> MB</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-table text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-green-600">Tables</p>
                    <p class="text-2xl font-bold text-green-900"><?php echo count($stats['tables']); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-key text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-purple-600">Indexes</p>
                    <p class="text-2xl font-bold text-purple-900"><?php echo count($stats['indexes']); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-link text-orange-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-orange-600">Foreign Keys</p>
                    <p class="text-2xl font-bold text-orange-900"><?php echo count($stats['foreign_keys']); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="border-b border-gray-200">
            <nav class="flex space-x-8 px-6" aria-label="Tabs">
                <button onclick="showTab('tables')" id="tables-tab" class="tab-button active py-4 px-1 border-b-2 border-primary-500 font-medium text-sm text-primary-600">
                    <i class="fas fa-table mr-2"></i>Tables
                </button>
                <button onclick="showTab('indexes')" id="indexes-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-key mr-2"></i>Indexes
                </button>
                <button onclick="showTab('performance')" id="performance-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-tachometer-alt mr-2"></i>Performance
                </button>
                <button onclick="showTab('recommendations')" id="recommendations-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-lightbulb mr-2"></i>Recommendations
                </button>
            </nav>
        </div>

        <div class="p-6">
            <!-- Tables Tab -->
            <div id="tables-content" class="tab-content">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Table Analysis</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Table</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rows</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size (MB)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data (MB)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Index (MB)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Updated</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($stats['tables'] as $table): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($table['table_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo number_format($table['table_rows']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $table['size_mb']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $table['data_mb']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $table['index_mb']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $table['update_time'] ? formatDate($table['update_time'], 'M j, Y') : 'Never'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Indexes Tab -->
            <div id="indexes-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Index Analysis</h2>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Table</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Index</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Column</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cardinality</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unique</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($stats['indexes'] as $index): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($index['table_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($index['index_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($index['column_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($index['index_type']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo number_format($index['cardinality']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            <?php echo $index['non_unique'] == 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                            <?php echo $index['non_unique'] == 0 ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Performance Tab -->
            <div id="performance-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Performance Metrics</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($stats['performance'] as $metric): ?>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($metric['Variable_name']); ?></span>
                                <span class="text-sm text-gray-900"><?php echo htmlspecialchars($metric['Value']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recommendations Tab -->
            <div id="recommendations-content" class="tab-content hidden">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Optimization Recommendations</h2>
                
                <div class="space-y-6">
                    <!-- Large Tables -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h3 class="text-lg font-medium text-yellow-800">Large Tables</h3>
                                <p class="text-sm text-yellow-700 mt-1">Tables that are larger than 10MB may benefit from optimization.</p>
                                <ul class="mt-2 text-sm text-yellow-700">
                                    <?php foreach ($stats['tables'] as $table): ?>
                                        <?php if ($table['size_mb'] > 10): ?>
                                            <li>• <?php echo htmlspecialchars($table['table_name']); ?> (<?php echo $table['size_mb']; ?> MB)</li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Missing Indexes -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h3 class="text-lg font-medium text-blue-800">Index Optimization</h3>
                                <p class="text-sm text-blue-700 mt-1">Consider adding indexes on frequently queried columns.</p>
                                <ul class="mt-2 text-sm text-blue-700">
                                    <li>• Add indexes on foreign key columns</li>
                                    <li>• Add indexes on columns used in WHERE clauses</li>
                                    <li>• Consider composite indexes for multi-column queries</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Database Maintenance -->
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-start">
                            <i class="fas fa-tools text-green-600 text-xl mr-3 mt-1"></i>
                            <div>
                                <h3 class="text-lg font-medium text-green-800">Maintenance Tasks</h3>
                                <p class="text-sm text-green-700 mt-1">Regular maintenance tasks to keep your database optimized.</p>
                                <ul class="mt-2 text-sm text-green-700">
                                    <li>• Run ANALYZE TABLE on all tables monthly</li>
                                    <li>• Optimize tables with OPTIMIZE TABLE</li>
                                    <li>• Check for unused indexes and remove them</li>
                                    <li>• Monitor slow query log for performance issues</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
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

    function refreshAnalysis() {
        location.reload();
    }
</script>

<?php include '../includes/footer.php'; ?>
