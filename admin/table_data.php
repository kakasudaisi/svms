<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Table Data';

$table_name = $_GET['table'] ?? '';
if (empty($table_name)) {
    header('Location: database_manager.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$page = intval($_GET['page'] ?? 1);
$limit = 50;
$offset = ($page - 1) * $limit;

// Get table data
$count_query = "SELECT COUNT(*) as total FROM `$table_name`";
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch()['total'];
$total_pages = ceil($total_records / $limit);

$data_query = "SELECT * FROM `$table_name` LIMIT $limit OFFSET $offset";
$data_result = $conn->query($data_query);
$data = $data_result->fetchAll();

// Get column information
$columns_query = "DESCRIBE `$table_name`";
$columns_result = $conn->query($columns_query);
$columns = $columns_result->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Table Data: <?php echo htmlspecialchars($table_name); ?></h1>
                <p class="text-gray-600 mt-2">View and manage table data</p>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="exportData()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                    <i class="fas fa-download mr-2"></i>Export Data
                </button>
                <a href="table_structure.php?table=<?php echo $table_name; ?>" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-eye mr-2"></i>View Structure
                </a>
                <a href="database_manager.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Database Manager
                </a>
            </div>
        </div>
    </div>

    <!-- Table Information -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-table text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-blue-600">Total Records</p>
                    <p class="text-2xl font-bold text-blue-900"><?php echo number_format($total_records); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-columns text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-green-600">Columns</p>
                    <p class="text-2xl font-bold text-green-900"><?php echo count($columns); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-file-alt text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-purple-600">Current Page</p>
                    <p class="text-2xl font-bold text-purple-900"><?php echo $page; ?> of <?php echo $total_pages; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <i class="fas fa-list text-orange-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm text-orange-600">Records per Page</p>
                    <p class="text-2xl font-bold text-orange-900"><?php echo $limit; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Table Data</h2>
                <div class="flex items-center space-x-4">
                    <div class="text-sm text-gray-500">
                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_records); ?> of <?php echo number_format($total_records); ?> records
                    </div>
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php echo htmlspecialchars($column['Field']); ?>
                                <?php if ($column['Key'] === 'PRI'): ?>
                                    <span class="ml-1 text-yellow-600">*</span>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="<?php echo count($columns) + 1; ?>" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p>No data found in this table</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <?php foreach ($columns as $column): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                        $value = $row[$column['Field']];
                                        if ($value === null) {
                                            echo '<span class="text-gray-400 italic">NULL</span>';
                                        } elseif (strlen($value) > 100) {
                                            echo '<span title="' . htmlspecialchars($value) . '">' . htmlspecialchars(substr($value, 0, 100)) . '...</span>';
                                        } else {
                                            echo htmlspecialchars($value);
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="viewRecord(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-blue-600 hover:text-blue-900">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="editRecord(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteRecord(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="px-6 py-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <a href="?table=<?php echo $table_name; ?>&page=1" 
                           class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 <?php echo $page == 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                        <a href="?table=<?php echo $table_name; ?>&page=<?php echo max(1, $page - 1); ?>" 
                           class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 <?php echo $page == 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                            <i class="fas fa-angle-left"></i>
                        </a>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?table=<?php echo $table_name; ?>&page=<?php echo $i; ?>" 
                               class="px-3 py-2 text-sm <?php echo $i == $page ? 'bg-primary-600 text-white' : 'text-gray-500 hover:text-gray-700'; ?> rounded">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <a href="?table=<?php echo $table_name; ?>&page=<?php echo min($total_pages, $page + 1); ?>" 
                           class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 <?php echo $page == $total_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                        <a href="?table=<?php echo $table_name; ?>&page=<?php echo $total_pages; ?>" 
                           class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 <?php echo $page == $total_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    </div>
                    
                    <div class="text-sm text-gray-500">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- View Record Modal -->
<div id="viewRecordModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Record Details</h3>
                <button onclick="closeViewRecordModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="recordDetails" class="space-y-4">
                <!-- Record details will be populated here -->
            </div>
            
            <div class="flex items-center justify-end mt-6">
                <button onclick="closeViewRecordModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function exportData() {
        const tableName = '<?php echo $table_name; ?>';
        const csvContent = generateCSV();
        
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${tableName}_data.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    function generateCSV() {
        const table = document.querySelector('table');
        const rows = table.querySelectorAll('tr');
        const csv = [];
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td, th');
            const rowData = Array.from(cells).map(cell => {
                const text = cell.textContent.trim();
                return `"${text.replace(/"/g, '""')}"`;
            });
            csv.push(rowData.join(','));
        });
        
        return csv.join('\n');
    }

    function viewRecord(record) {
        const modal = document.getElementById('viewRecordModal');
        const details = document.getElementById('recordDetails');
        
        let html = '';
        for (const [key, value] of Object.entries(record)) {
            html += `
                <div class="flex items-start space-x-4">
                    <div class="w-1/3">
                        <label class="block text-sm font-medium text-gray-700">${key}</label>
                    </div>
                    <div class="w-2/3">
                        <p class="text-sm text-gray-900 break-words">${value === null ? 'NULL' : value}</p>
                    </div>
                </div>
            `;
        }
        
        details.innerHTML = html;
        modal.classList.remove('hidden');
    }

    function closeViewRecordModal() {
        document.getElementById('viewRecordModal').classList.add('hidden');
    }

    function editRecord(record) {
        // This would open an edit form
        alert('Edit functionality would be implemented here');
    }

    function deleteRecord(record) {
        if (confirm('Are you sure you want to delete this record?')) {
            // This would delete the record
            alert('Delete functionality would be implemented here');
        }
    }

    // Close modal when clicking outside
    document.getElementById('viewRecordModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeViewRecordModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
