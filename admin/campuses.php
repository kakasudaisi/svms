<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Campus Management';

$db = new Database();
$conn = $db->getConnection();

$success = '';
$error = '';
$action = $_GET['action'] ?? 'list';
$campus_id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = $_POST['operation'] ?? '';
    
    try {
        switch ($operation) {
            case 'create_campus':
                $campus_name = sanitizeInput($_POST['campus_name']);
                $location = sanitizeInput($_POST['location']);
                $description = sanitizeInput($_POST['description']);
                $contact_email = sanitizeInput($_POST['contact_email']);
                $contact_phone = sanitizeInput($_POST['contact_phone']);
                $address = sanitizeInput($_POST['address']);
                $established_date = $_POST['established_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validation
                if (empty($campus_name)) {
                    throw new Exception('Campus name is required');
                }
                
                if (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
                
                $query = "INSERT INTO Campuses (campus_name, location, description, contact_email, contact_phone, address, established_date, is_active, created_by) 
                         VALUES (:campus_name, :location, :description, :contact_email, :contact_phone, :address, :established_date, :is_active, :created_by)";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':campus_name', $campus_name);
                $stmt->bindParam(':location', $location);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':contact_email', $contact_email);
                $stmt->bindParam(':contact_phone', $contact_phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':established_date', $established_date);
                $stmt->bindParam(':is_active', $is_active);
                $stmt->bindParam(':created_by', $_SESSION['user_id']);
                
                $stmt->execute();
                $success = "Campus '$campus_name' created successfully";
                logActivity('CAMPUS_CREATED', "Campus $campus_name created");
                break;
                
            case 'update_campus':
                $campus_id = $_POST['campus_id'];
                $campus_name = sanitizeInput($_POST['campus_name']);
                $location = sanitizeInput($_POST['location']);
                $description = sanitizeInput($_POST['description']);
                $contact_email = sanitizeInput($_POST['contact_email']);
                $contact_phone = sanitizeInput($_POST['contact_phone']);
                $address = sanitizeInput($_POST['address']);
                $established_date = $_POST['established_date'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validation
                if (empty($campus_name)) {
                    throw new Exception('Campus name is required');
                }
                
                if (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
                
                $query = "UPDATE Campuses SET 
                         campus_name = :campus_name,
                         location = :location,
                         description = :description,
                         contact_email = :contact_email,
                         contact_phone = :contact_phone,
                         address = :address,
                         established_date = :established_date,
                         is_active = :is_active,
                         updated_by = :updated_by,
                         updated_at = CURRENT_TIMESTAMP
                         WHERE campus_id = :campus_id AND deleted_at IS NULL";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':campus_id', $campus_id);
                $stmt->bindParam(':campus_name', $campus_name);
                $stmt->bindParam(':location', $location);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':contact_email', $contact_email);
                $stmt->bindParam(':contact_phone', $contact_phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':established_date', $established_date);
                $stmt->bindParam(':is_active', $is_active);
                $stmt->bindParam(':updated_by', $_SESSION['user_id']);
                
                $stmt->execute();
                $success = "Campus '$campus_name' updated successfully";
                logActivity('CAMPUS_UPDATED', "Campus $campus_name updated");
                break;
                
            case 'soft_delete_campus':
                $campus_id = $_POST['campus_id'];
                $reason = sanitizeInput($_POST['delete_reason']);
                
                // Check if campus has active faculties
                $check_query = "SELECT COUNT(*) as faculty_count FROM Faculties f 
                               INNER JOIN Campuses c ON f.campus_id = c.campus_id 
                               WHERE c.campus_id = :campus_id AND c.deleted_at IS NULL";
                $check_stmt = $conn->prepare($check_query);
                $check_stmt->bindParam(':campus_id', $campus_id);
                $check_stmt->execute();
                $faculty_count = $check_stmt->fetch()['faculty_count'];
                
                if ($faculty_count > 0) {
                    throw new Exception("Cannot delete campus. It has $faculty_count active faculties. Please reassign or delete them first.");
                }
                
                $query = "UPDATE Campuses SET 
                         deleted_at = CURRENT_TIMESTAMP,
                         deleted_by = :deleted_by,
                         is_active = FALSE
                         WHERE campus_id = :campus_id AND deleted_at IS NULL";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':campus_id', $campus_id);
                $stmt->bindParam(':deleted_by', $_SESSION['user_id']);
                
                $stmt->execute();
                $success = "Campus soft deleted successfully";
                logActivity('CAMPUS_SOFT_DELETED', "Campus soft deleted. Reason: $reason");
                break;
                
            case 'restore_campus':
                $campus_id = $_POST['campus_id'];
                
                $query = "UPDATE Campuses SET 
                         deleted_at = NULL,
                         deleted_by = NULL,
                         is_active = TRUE
                         WHERE campus_id = :campus_id AND deleted_at IS NOT NULL";
                
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':campus_id', $campus_id);
                
                $stmt->execute();
                $success = "Campus restored successfully";
                logActivity('CAMPUS_RESTORED', "Campus restored");
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get campuses data
$campuses = [];
$campus = null;

try {
    if ($action === 'edit' && $campus_id) {
        // Get single campus for editing
        $query = "SELECT * FROM Campuses WHERE campus_id = :campus_id AND deleted_at IS NULL";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':campus_id', $campus_id);
        $stmt->execute();
        $campus = $stmt->fetch();
        
        if (!$campus) {
            $error = "Campus not found";
            $action = 'list';
        }
    } else {
        // Get all campuses (including soft deleted for admin view)
        $query = "SELECT c.*, 
                 CONCAT(s.first_name, ' ', s.last_name) as created_by_name,
                 CONCAT(s2.first_name, ' ', s2.last_name) as updated_by_name,
                 CONCAT(s3.first_name, ' ', s3.last_name) as deleted_by_name
                 FROM Campuses c
                 LEFT JOIN Staff s ON c.created_by = s.staff_id
                 LEFT JOIN Staff s2 ON c.updated_by = s2.staff_id
                 LEFT JOIN Staff s3 ON c.deleted_by = s3.staff_id
                 ORDER BY c.deleted_at IS NULL DESC, c.campus_name ASC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $campuses = $stmt->fetchAll();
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
                <h1 class="text-3xl font-bold text-gray-900">Campus Management</h1>
                <p class="text-gray-600 mt-2">Manage institutional campuses with soft delete functionality</p>
            </div>
            <div class="flex items-center space-x-4">
                <?php if ($action === 'list'): ?>
                    <button onclick="showCreateModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Add Campus
                    </button>
                <?php else: ?>
                    <a href="campuses.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                        <i class="fas fa-arrow-left mr-2"></i>Back to List
                    </a>
                <?php endif; ?>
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

    <?php if ($action === 'list'): ?>
        <!-- Campus Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        <i class="fas fa-building text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Campuses</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count($campuses); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        <i class="fas fa-check-circle text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count(array_filter($campuses, function($c) { return $c['is_active'] && !$c['deleted_at']; })); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                        <i class="fas fa-pause-circle text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Inactive</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count(array_filter($campuses, function($c) { return !$c['is_active'] && !$c['deleted_at']; })); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-red-100 text-red-600">
                        <i class="fas fa-trash text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Deleted</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo count(array_filter($campuses, function($c) { return $c['deleted_at']; })); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
            <div class="p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                    <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Search campuses..." 
                                   class="w-full sm:w-64 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                        </div>
                        
                        <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="deleted">Deleted</option>
                        </select>
                    </div>
                    
                    <div class="flex items-center space-x-2">
                        <button onclick="exportCampuses()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                            <i class="fas fa-download mr-2"></i>Export
                        </button>
                        <button onclick="showCreateModal()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition duration-200">
                            <i class="fas fa-plus mr-2"></i>Add Campus
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Campus Cards View -->
        <div id="cardsView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <?php foreach ($campuses as $campus): ?>
                <div class="campus-card bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200 <?php echo $campus['deleted_at'] ? 'opacity-75 border-red-200' : ''; ?>" 
                     data-campus-id="<?php echo $campus['campus_id']; ?>"
                     data-campus-name="<?php echo htmlspecialchars($campus['campus_name']); ?>"
                     data-location="<?php echo htmlspecialchars($campus['location']); ?>"
                     data-status="<?php echo $campus['deleted_at'] ? 'deleted' : ($campus['is_active'] ? 'active' : 'inactive'); ?>">
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900 mb-1">
                                    <?php echo htmlspecialchars($campus['campus_name']); ?>
                                    <?php if ($campus['deleted_at']): ?>
                                        <span class="ml-2 text-red-600 text-sm">(Deleted)</span>
                                    <?php endif; ?>
                                </h3>
                                <p class="text-sm text-gray-600 flex items-center">
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    <?php echo htmlspecialchars($campus['location']); ?>
                                </p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <?php if ($campus['deleted_at']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        <i class="fas fa-trash mr-1"></i>Deleted
                                    </span>
                                <?php elseif ($campus['is_active']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check mr-1"></i>Active
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-pause mr-1"></i>Inactive
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($campus['description']): ?>
                            <p class="text-sm text-gray-600 mb-4 line-clamp-2">
                                <?php echo htmlspecialchars(substr($campus['description'], 0, 100)) . (strlen($campus['description']) > 100 ? '...' : ''); ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="space-y-2 mb-4">
                            <?php if ($campus['contact_email']): ?>
                                <p class="text-sm text-gray-600 flex items-center">
                                    <i class="fas fa-envelope mr-2"></i>
                                    <?php echo htmlspecialchars($campus['contact_email']); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($campus['contact_phone']): ?>
                                <p class="text-sm text-gray-600 flex items-center">
                                    <i class="fas fa-phone mr-2"></i>
                                    <?php echo htmlspecialchars($campus['contact_phone']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div class="text-xs text-gray-500">
                                Created <?php echo formatDate($campus['created_at'], 'M j, Y'); ?>
                            </div>
                            <div class="flex items-center space-x-2">
                                <button onclick="viewCampus(<?php echo $campus['campus_id']; ?>)" class="text-purple-600 hover:text-purple-900 p-2 rounded-lg hover:bg-purple-50">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($campus['deleted_at']): ?>
                                    <button onclick="restoreCampus(<?php echo $campus['campus_id']; ?>)" class="text-green-600 hover:text-green-900 p-2 rounded-lg hover:bg-green-50">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                <?php else: ?>
                                    <button onclick="editCampus(<?php echo $campus['campus_id']; ?>)" class="text-blue-600 hover:text-blue-900 p-2 rounded-lg hover:bg-blue-50">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="softDeleteCampus(<?php echo $campus['campus_id']; ?>)" class="text-red-600 hover:text-red-900 p-2 rounded-lg hover:bg-red-50">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Dataset Table View -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Campus Dataset</h2>
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <button id="toggleView" onclick="toggleView()" class="bg-gray-100 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-200 transition duration-200">
                                <i class="fas fa-table mr-2"></i>Table View
                            </button>
                        </div>
                        <div class="flex items-center space-x-2">
                            <select id="pageSize" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                <option value="10">10 per page</option>
                                <option value="25" selected>25 per page</option>
                                <option value="50">50 per page</option>
                                <option value="100">100 per page</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="tableView" class="hidden">
                <div class="overflow-x-auto">
                    <table id="campusTable" class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" onclick="sortTable('campus_name')">
                                    Campus <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" onclick="sortTable('location')">
                                    Location <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" onclick="sortTable('contact_email')">
                                    Contact <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" onclick="sortTable('is_active')">
                                    Status <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer" onclick="sortTable('created_at')">
                                    Created <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($campuses as $campus): ?>
                                <tr class="campus-row hover:bg-gray-50 <?php echo $campus['deleted_at'] ? 'bg-red-50' : ''; ?>" 
                                    data-campus-id="<?php echo $campus['campus_id']; ?>"
                                    data-campus-name="<?php echo htmlspecialchars($campus['campus_name']); ?>"
                                    data-location="<?php echo htmlspecialchars($campus['location']); ?>"
                                    data-status="<?php echo $campus['deleted_at'] ? 'deleted' : ($campus['is_active'] ? 'active' : 'inactive'); ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($campus['campus_name']); ?>
                                                    <?php if ($campus['deleted_at']): ?>
                                                        <span class="ml-2 text-red-600 text-xs">(Deleted)</span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($campus['description']): ?>
                                                    <div class="text-sm text-gray-500 truncate max-w-xs">
                                                        <?php echo htmlspecialchars(substr($campus['description'], 0, 50)) . (strlen($campus['description']) > 50 ? '...' : ''); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($campus['location']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php if ($campus['contact_email']): ?>
                                            <div class="text-sm text-gray-900"><?php echo htmlspecialchars($campus['contact_email']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($campus['contact_phone']): ?>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($campus['contact_phone']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($campus['deleted_at']): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                <i class="fas fa-trash mr-1"></i>Deleted
                                            </span>
                                        <?php elseif ($campus['is_active']): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <i class="fas fa-check mr-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                <i class="fas fa-pause mr-1"></i>Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <div><?php echo formatDate($campus['created_at'], 'M j, Y'); ?></div>
                                        <div class="text-xs text-gray-500">by <?php echo htmlspecialchars($campus['created_by_name'] ?? 'System'); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center space-x-2">
                                            <button onclick="viewCampus(<?php echo $campus['campus_id']; ?>)" class="text-purple-600 hover:text-purple-900 p-2 rounded-lg hover:bg-purple-50">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($campus['deleted_at']): ?>
                                                <button onclick="restoreCampus(<?php echo $campus['campus_id']; ?>)" class="text-green-600 hover:text-green-900 p-2 rounded-lg hover:bg-green-50">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            <?php else: ?>
                                                <button onclick="editCampus(<?php echo $campus['campus_id']; ?>)" class="text-blue-600 hover:text-blue-900 p-2 rounded-lg hover:bg-blue-50">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="softDeleteCampus(<?php echo $campus['campus_id']; ?>)" class="text-red-600 hover:text-red-900 p-2 rounded-lg hover:bg-red-50">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div id="pagination" class="px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing <span id="showingStart">1</span> to <span id="showingEnd">25</span> of <span id="totalRecords"><?php echo count($campuses); ?></span> results
                        </div>
                        <div class="flex items-center space-x-2">
                            <button id="prevPage" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div id="pageNumbers" class="flex items-center space-x-1">
                                <!-- Page numbers will be generated here -->
                            </div>
                            <button id="nextPage" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($action === 'edit' && $campus): ?>
        <!-- Edit Campus Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Edit Campus: <?php echo htmlspecialchars($campus['campus_name']); ?></h2>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="operation" value="update_campus">
                <input type="hidden" name="campus_id" value="<?php echo $campus['campus_id']; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="campus_name" class="block text-sm font-medium text-gray-700 mb-2">Campus Name *</label>
                        <input type="text" id="campus_name" name="campus_name" required
                               value="<?php echo htmlspecialchars($campus['campus_name']); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" id="location" name="location"
                               value="<?php echo htmlspecialchars($campus['location']); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="contact_email" class="block text-sm font-medium text-gray-700 mb-2">Contact Email</label>
                        <input type="email" id="contact_email" name="contact_email"
                               value="<?php echo htmlspecialchars($campus['contact_email']); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="contact_phone" class="block text-sm font-medium text-gray-700 mb-2">Contact Phone</label>
                        <input type="tel" id="contact_phone" name="contact_phone"
                               value="<?php echo htmlspecialchars($campus['contact_phone']); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="established_date" class="block text-sm font-medium text-gray-700 mb-2">Established Date</label>
                        <input type="date" id="established_date" name="established_date"
                               value="<?php echo $campus['established_date']; ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" value="1"
                               <?php echo $campus['is_active'] ? 'checked' : ''; ?>
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm text-gray-700">
                            Active Campus
                        </label>
                    </div>
                </div>
                
                <div class="mt-6">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea id="description" name="description" rows="4"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"><?php echo htmlspecialchars($campus['description']); ?></textarea>
                </div>
                
                <div class="mt-6">
                    <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                    <textarea id="address" name="address" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"><?php echo htmlspecialchars($campus['address']); ?></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-4 mt-8">
                    <a href="campuses.php" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Update Campus
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- Create Campus Modal -->
<div id="createModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Add New Campus</h3>
                <button onclick="closeCreateModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="createForm">
                <input type="hidden" name="operation" value="create_campus">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="create_campus_name" class="block text-sm font-medium text-gray-700 mb-2">Campus Name *</label>
                        <input type="text" id="create_campus_name" name="campus_name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="create_location" class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" id="create_location" name="location"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="create_contact_email" class="block text-sm font-medium text-gray-700 mb-2">Contact Email</label>
                        <input type="email" id="create_contact_email" name="contact_email"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="create_contact_phone" class="block text-sm font-medium text-gray-700 mb-2">Contact Phone</label>
                        <input type="tel" id="create_contact_phone" name="contact_phone"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="create_established_date" class="block text-sm font-medium text-gray-700 mb-2">Established Date</label>
                        <input type="date" id="create_established_date" name="established_date"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div class="flex items-center">
                        <input type="checkbox" id="create_is_active" name="is_active" value="1" checked
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                        <label for="create_is_active" class="ml-2 block text-sm text-gray-700">
                            Active Campus
                        </label>
                    </div>
                </div>
                
                <div class="mt-4">
                    <label for="create_description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea id="create_description" name="description" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"></textarea>
                </div>
                
                <div class="mt-4">
                    <label for="create_address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                    <textarea id="create_address" name="address" rows="2"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeCreateModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Create Campus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Soft Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Confirm Soft Delete</h3>
                <button onclick="closeDeleteModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <p class="text-sm text-gray-600">Are you sure you want to soft delete this campus? This action can be reversed.</p>
            </div>
            
            <form method="POST" id="deleteForm">
                <input type="hidden" name="operation" value="soft_delete_campus">
                <input type="hidden" name="campus_id" id="delete_campus_id">
                
                <div class="mb-4">
                    <label for="delete_reason" class="block text-sm font-medium text-gray-700 mb-2">Reason for deletion</label>
                    <textarea id="delete_reason" name="delete_reason" rows="3" required
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                              placeholder="Please provide a reason for deleting this campus..."></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-4">
                    <button type="button" onclick="closeDeleteModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        Soft Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Campus Modal -->
<div id="viewModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Campus Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="campusDetails" class="space-y-4">
                <!-- Campus details will be populated here -->
            </div>
            
            <div class="flex items-center justify-end mt-6">
                <button onclick="closeViewModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Global variables for dataset management
    let currentPage = 1;
    let pageSize = 25;
    let sortColumn = '';
    let sortDirection = 'asc';
    let searchTerm = '';
    let statusFilter = '';
    let isTableView = false;

    // Initialize the page
    document.addEventListener('DOMContentLoaded', function() {
        initializeDataset();
        setupEventListeners();
        updatePagination();
    });

    function initializeDataset() {
        // Set up search functionality
        const searchInput = document.getElementById('searchInput');
        const statusFilterSelect = document.getElementById('statusFilter');
        
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                searchTerm = this.value.toLowerCase();
                filterAndDisplayData();
            });
        }
        
        if (statusFilterSelect) {
            statusFilterSelect.addEventListener('change', function() {
                statusFilter = this.value;
                filterAndDisplayData();
            });
        }
    }

    function setupEventListeners() {
        // Page size change
        const pageSizeSelect = document.getElementById('pageSize');
        if (pageSizeSelect) {
            pageSizeSelect.addEventListener('change', function() {
                pageSize = parseInt(this.value);
                currentPage = 1;
                updatePagination();
                filterAndDisplayData();
            });
        }

        // Pagination buttons
        const prevButton = document.getElementById('prevPage');
        const nextButton = document.getElementById('nextPage');
        
        if (prevButton) {
            prevButton.addEventListener('click', function() {
                if (currentPage > 1) {
                    currentPage--;
                    updatePagination();
                    filterAndDisplayData();
                }
            });
        }
        
        if (nextButton) {
            nextButton.addEventListener('click', function() {
                const totalPages = Math.ceil(getFilteredData().length / pageSize);
                if (currentPage < totalPages) {
                    currentPage++;
                    updatePagination();
                    filterAndDisplayData();
                }
            });
        }
    }

    function getFilteredData() {
        const allCards = document.querySelectorAll('.campus-card, .campus-row');
        const filteredData = [];
        
        allCards.forEach(card => {
            const campusName = card.dataset.campusName.toLowerCase();
            const location = card.dataset.location.toLowerCase();
            const status = card.dataset.status;
            
            let matchesSearch = true;
            let matchesStatus = true;
            
            if (searchTerm) {
                matchesSearch = campusName.includes(searchTerm) || location.includes(searchTerm);
            }
            
            if (statusFilter) {
                matchesStatus = status === statusFilter;
            }
            
            if (matchesSearch && matchesStatus) {
                filteredData.push(card);
            }
        });
        
        return filteredData;
    }

    function filterAndDisplayData() {
        const filteredData = getFilteredData();
        const startIndex = (currentPage - 1) * pageSize;
        const endIndex = startIndex + pageSize;
        const pageData = filteredData.slice(startIndex, endIndex);
        
        // Hide all cards/rows
        document.querySelectorAll('.campus-card, .campus-row').forEach(item => {
            item.style.display = 'none';
        });
        
        // Show filtered data
        pageData.forEach(item => {
            item.style.display = '';
        });
        
        updatePagination();
    }

    function updatePagination() {
        const filteredData = getFilteredData();
        const totalPages = Math.ceil(filteredData.length / pageSize);
        const startRecord = (currentPage - 1) * pageSize + 1;
        const endRecord = Math.min(currentPage * pageSize, filteredData.length);
        
        // Update pagination info
        const showingStart = document.getElementById('showingStart');
        const showingEnd = document.getElementById('showingEnd');
        const totalRecords = document.getElementById('totalRecords');
        
        if (showingStart) showingStart.textContent = startRecord;
        if (showingEnd) showingEnd.textContent = endRecord;
        if (totalRecords) totalRecords.textContent = filteredData.length;
        
        // Update pagination buttons
        const prevButton = document.getElementById('prevPage');
        const nextButton = document.getElementById('nextPage');
        
        if (prevButton) {
            prevButton.disabled = currentPage === 1;
            prevButton.classList.toggle('opacity-50', currentPage === 1);
        }
        
        if (nextButton) {
            nextButton.disabled = currentPage === totalPages;
            nextButton.classList.toggle('opacity-50', currentPage === totalPages);
        }
        
        // Generate page numbers
        generatePageNumbers(totalPages);
    }

    function generatePageNumbers(totalPages) {
        const pageNumbersContainer = document.getElementById('pageNumbers');
        if (!pageNumbersContainer) return;
        
        pageNumbersContainer.innerHTML = '';
        
        const maxVisiblePages = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
        
        if (endPage - startPage + 1 < maxVisiblePages) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const pageButton = document.createElement('button');
            pageButton.textContent = i;
            pageButton.className = `px-3 py-2 text-sm rounded-lg ${
                i === currentPage 
                    ? 'bg-primary-600 text-white' 
                    : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'
            }`;
            pageButton.addEventListener('click', function() {
                currentPage = i;
                updatePagination();
                filterAndDisplayData();
            });
            pageNumbersContainer.appendChild(pageButton);
        }
    }

    function sortTable(column) {
        if (sortColumn === column) {
            sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            sortColumn = column;
            sortDirection = 'asc';
        }
        
        // Update sort indicators
        document.querySelectorAll('th i').forEach(icon => {
            icon.className = 'fas fa-sort ml-1';
        });
        
        const currentIcon = event.target.querySelector('i');
        if (currentIcon) {
            currentIcon.className = `fas fa-sort-${sortDirection === 'asc' ? 'up' : 'down'} ml-1`;
        }
        
        // Sort the data
        sortData();
    }

    function sortData() {
        const tbody = document.querySelector('#campusTable tbody');
        if (!tbody) return;
        
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        rows.sort((a, b) => {
            let aValue = '';
            let bValue = '';
            
            switch (sortColumn) {
                case 'campus_name':
                    aValue = a.dataset.campusName.toLowerCase();
                    bValue = b.dataset.campusName.toLowerCase();
                    break;
                case 'location':
                    aValue = a.dataset.location.toLowerCase();
                    bValue = b.dataset.location.toLowerCase();
                    break;
                case 'created_at':
                    aValue = new Date(a.cells[4].textContent);
                    bValue = new Date(b.cells[4].textContent);
                    break;
                default:
                    return 0;
            }
            
            if (aValue < bValue) return sortDirection === 'asc' ? -1 : 1;
            if (aValue > bValue) return sortDirection === 'asc' ? 1 : -1;
            return 0;
        });
        
        rows.forEach(row => tbody.appendChild(row));
    }

    function toggleView() {
        const cardsView = document.getElementById('cardsView');
        const tableView = document.getElementById('tableView');
        const toggleButton = document.getElementById('toggleView');
        
        if (isTableView) {
            // Switch to cards view
            cardsView.classList.remove('hidden');
            tableView.classList.add('hidden');
            toggleButton.innerHTML = '<i class="fas fa-table mr-2"></i>Table View';
            isTableView = false;
        } else {
            // Switch to table view
            cardsView.classList.add('hidden');
            tableView.classList.remove('hidden');
            toggleButton.innerHTML = '<i class="fas fa-th-large mr-2"></i>Cards View';
            isTableView = true;
        }
    }

    function exportCampuses() {
        const filteredData = getFilteredData();
        const csvContent = generateCSV(filteredData);
        
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `campuses_export_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    function generateCSV(data) {
        const headers = ['Campus Name', 'Location', 'Contact Email', 'Contact Phone', 'Status', 'Created Date', 'Description'];
        const csv = [headers.join(',')];
        
        data.forEach(card => {
            const row = [
                `"${card.dataset.campusName}"`,
                `"${card.dataset.location}"`,
                `"${card.querySelector('[data-email]')?.textContent || ''}"`,
                `"${card.querySelector('[data-phone]')?.textContent || ''}"`,
                `"${card.dataset.status}"`,
                `"${card.querySelector('[data-created]')?.textContent || ''}"`,
                `"${card.querySelector('[data-description]')?.textContent || ''}"`
            ];
            csv.push(row.join(','));
        });
        
        return csv.join('\n');
    }

    function editCampus(campusId) {
        window.location.href = `?action=edit&id=${campusId}`;
    }

    // Modal functions
    function showCreateModal() {
        document.getElementById('createModal').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('createModal').classList.add('hidden');
    }

    function softDeleteCampus(campusId) {
        document.getElementById('delete_campus_id').value = campusId;
        document.getElementById('deleteModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }

    function restoreCampus(campusId) {
        if (confirm('Are you sure you want to restore this campus?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="operation" value="restore_campus">
                <input type="hidden" name="campus_id" value="${campusId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function viewCampus(campusId) {
        fetch(`ajax/get_campus.php?id=${campusId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const campus = data.campus;
                    const details = document.getElementById('campusDetails');
                    
                    details.innerHTML = `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Campus Name</label>
                                <p class="text-sm text-gray-900">${campus.campus_name}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Location</label>
                                <p class="text-sm text-gray-900">${campus.location || 'Not specified'}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Contact Email</label>
                                <p class="text-sm text-gray-900">${campus.contact_email || 'Not specified'}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Contact Phone</label>
                                <p class="text-sm text-gray-900">${campus.contact_phone || 'Not specified'}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Established Date</label>
                                <p class="text-sm text-gray-900">${campus.established_date || 'Not specified'}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Status</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                    campus.deleted_at ? 'bg-red-100 text-red-800' : 
                                    campus.is_active ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'
                                }">
                                    ${campus.deleted_at ? 'Deleted' : campus.is_active ? 'Active' : 'Inactive'}
                                </span>
                            </div>
                        </div>
                        ${campus.description ? `
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Description</label>
                                <p class="text-sm text-gray-900">${campus.description}</p>
                            </div>
                        ` : ''}
                        ${campus.address ? `
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Address</label>
                                <p class="text-sm text-gray-900">${campus.address}</p>
                            </div>
                        ` : ''}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Created</label>
                                <p class="text-sm text-gray-900">${campus.created_at} by ${campus.created_by_name || 'System'}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Last Updated</label>
                                <p class="text-sm text-gray-900">${campus.updated_at} by ${campus.updated_by_name || 'System'}</p>
                            </div>
                        </div>
                        ${campus.deleted_at ? `
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Deleted</label>
                                <p class="text-sm text-gray-900">${campus.deleted_at} by ${campus.deleted_by_name || 'System'}</p>
                            </div>
                        ` : ''}
                    `;
                    
                    document.getElementById('viewModal').classList.remove('hidden');
                } else {
                    alert('Error loading campus details');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading campus details');
            });
    }

    function closeViewModal() {
        document.getElementById('viewModal').classList.add('hidden');
    }

    // Close modals when clicking outside
    document.getElementById('createModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCreateModal();
        }
    });

    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteModal();
        }
    });

    document.getElementById('viewModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeViewModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
