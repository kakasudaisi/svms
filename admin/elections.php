<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Elections Management';

$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? 'list';
$election_id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create' || $action === 'edit') {
        $title = sanitizeInput($_POST['title']);
        $position = sanitizeInput($_POST['position']);
        $min_cgpa = floatval($_POST['min_cgpa']);
        $scope_type = sanitizeInput($_POST['scope_type']);
        $scope_id = intval($_POST['scope_id']);
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        
        if ($action === 'create') {
            $query = "INSERT INTO Elections (title, position, min_cgpa_required, scope_type, scope_id, start_time, end_time) 
                      VALUES (:title, :position, :min_cgpa, :scope_type, :scope_id, :start_time, :end_time)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':position', $position);
            $stmt->bindParam(':min_cgpa', $min_cgpa);
            $stmt->bindParam(':scope_type', $scope_type);
            $stmt->bindParam(':scope_id', $scope_id);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);
            
            if ($stmt->execute()) {
                logActivity('ELECTION_CREATED', "Election created: $title");
                header('Location: elections.php?success=created');
                exit();
            }
        } else {
            $query = "UPDATE Elections SET title = :title, position = :position, min_cgpa_required = :min_cgpa, 
                      scope_type = :scope_type, scope_id = :scope_id, start_time = :start_time, end_time = :end_time 
                      WHERE election_id = :election_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':election_id', $election_id);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':position', $position);
            $stmt->bindParam(':min_cgpa', $min_cgpa);
            $stmt->bindParam(':scope_type', $scope_type);
            $stmt->bindParam(':scope_id', $scope_id);
            $stmt->bindParam(':start_time', $start_time);
            $stmt->bindParam(':end_time', $end_time);
            
            if ($stmt->execute()) {
                logActivity('ELECTION_UPDATED', "Election updated: $title");
                header('Location: elections.php?success=updated');
                exit();
            }
        }
    }
}

// Get elections list
$query = "SELECT e.*, 
          CASE 
              WHEN e.scope_type = 'CAMPUS' THEN c.campus_name
              WHEN e.scope_type = 'FACULTY' THEN f.faculty_name
              WHEN e.scope_type = 'DEPARTMENT' THEN d.dept_name
              WHEN e.scope_type = 'COURSE' THEN co.course_title
              ELSE 'Institution Wide'
          END as scope_name
          FROM Elections e
          LEFT JOIN Campuses c ON e.scope_type = 'CAMPUS' AND e.scope_id = c.campus_id
          LEFT JOIN Faculties f ON e.scope_type = 'FACULTY' AND e.scope_id = f.faculty_id
          LEFT JOIN Departments d ON e.scope_type = 'DEPARTMENT' AND e.scope_id = d.dept_id
          LEFT JOIN Courses co ON e.scope_type = 'COURSE' AND e.scope_id = co.course_id
          ORDER BY e.start_time DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$elections = $stmt->fetchAll();

// Get scope options
$campuses = $conn->query("SELECT * FROM Campuses ORDER BY campus_name")->fetchAll();
$faculties = $conn->query("SELECT * FROM Faculties ORDER BY faculty_name")->fetchAll();
$departments = $conn->query("SELECT * FROM Departments ORDER BY dept_name")->fetchAll();
$courses = $conn->query("SELECT * FROM Courses ORDER BY course_title")->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Elections Management</h1>
                <p class="text-gray-600 mt-2">Create and manage student elections</p>
            </div>
            <a href="?action=create" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition duration-200">
                <i class="fas fa-plus mr-2"></i>Create Election
            </a>
        </div>
    </div>

    <!-- Success Message -->
    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 alert-auto-hide">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                Election <?php echo $_GET['success'] === 'created' ? 'created' : 'updated'; ?> successfully!
            </div>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create' || $action === 'edit'): ?>
        <!-- Create/Edit Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-6">
                <?php echo $action === 'create' ? 'Create New Election' : 'Edit Election'; ?>
            </h2>
            
            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Election Title</label>
                        <input type="text" id="title" name="title" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="e.g., Student Union President Election"
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                    </div>
                    
                    <div>
                        <label for="position" class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                        <input type="text" id="position" name="position" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="e.g., President"
                               value="<?php echo isset($_POST['position']) ? htmlspecialchars($_POST['position']) : ''; ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="min_cgpa" class="block text-sm font-medium text-gray-700 mb-2">Minimum CGPA Required</label>
                        <input type="number" id="min_cgpa" name="min_cgpa" step="0.01" min="0" max="4.0"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="2.50"
                               value="<?php echo isset($_POST['min_cgpa']) ? htmlspecialchars($_POST['min_cgpa']) : '2.50'; ?>">
                    </div>
                    
                    <div>
                        <label for="scope_type" class="block text-sm font-medium text-gray-700 mb-2">Election Scope</label>
                        <select id="scope_type" name="scope_type" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                onchange="updateScopeOptions()">
                            <option value="">Select Scope</option>
                            <option value="INSTITUTION_WIDE">Institution Wide</option>
                            <option value="CAMPUS">Campus</option>
                            <option value="FACULTY">Faculty</option>
                            <option value="DEPARTMENT">Department</option>
                            <option value="COURSE">Course</option>
                        </select>
                    </div>
                </div>

                <div id="scope_id_container" style="display: none;">
                    <label for="scope_id" class="block text-sm font-medium text-gray-700 mb-2">Select Specific Scope</label>
                    <select id="scope_id" name="scope_id"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-gray-700 mb-2">Start Time</label>
                        <input type="datetime-local" id="start_time" name="start_time" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               value="<?php echo isset($_POST['start_time']) ? htmlspecialchars($_POST['start_time']) : ''; ?>">
                    </div>
                    
                    <div>
                        <label for="end_time" class="block text-sm font-medium text-gray-700 mb-2">End Time</label>
                        <input type="datetime-local" id="end_time" name="end_time" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               value="<?php echo isset($_POST['end_time']) ? htmlspecialchars($_POST['end_time']) : ''; ?>">
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-4">
                    <a href="elections.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition duration-200">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition duration-200">
                        <?php echo $action === 'create' ? 'Create Election' : 'Update Election'; ?>
                    </button>
                </div>
            </form>
        </div>

    <?php else: ?>
        <!-- Elections List -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">All Elections</h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Election</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Scope</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Period</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($elections as $election): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($election['title']); ?></div>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($election['position']); ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($election['scope_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div><?php echo formatDate($election['start_time'], 'M j, Y g:i A'); ?></div>
                                    <div class="text-gray-500">to <?php echo formatDate($election['end_time'], 'M j, Y g:i A'); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                    $status = getElectionStatus($election['start_time'], $election['end_time']);
                                    ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        <?php 
                                        echo $status === 'ACTIVE' ? 'bg-green-100 text-green-800' : 
                                             ($status === 'PENDING' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                        ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-2">
                                        <a href="?action=edit&id=<?php echo $election['election_id']; ?>" 
                                           class="text-primary-600 hover:text-primary-900">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="candidates.php?election_id=<?php echo $election['election_id']; ?>" 
                                           class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <a href="reports.php?election_id=<?php echo $election['election_id']; ?>" 
                                           class="text-purple-600 hover:text-purple-900">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    const scopeData = {
        'CAMPUS': <?php echo json_encode($campuses); ?>,
        'FACULTY': <?php echo json_encode($faculties); ?>,
        'DEPARTMENT': <?php echo json_encode($departments); ?>,
        'COURSE': <?php echo json_encode($courses); ?>
    };

    function updateScopeOptions() {
        const scopeType = document.getElementById('scope_type').value;
        const scopeIdContainer = document.getElementById('scope_id_container');
        const scopeIdSelect = document.getElementById('scope_id');
        
        if (scopeType === 'INSTITUTION_WIDE' || scopeType === '') {
            scopeIdContainer.style.display = 'none';
            scopeIdSelect.required = false;
        } else {
            scopeIdContainer.style.display = 'block';
            scopeIdSelect.required = true;
            
            // Clear existing options
            scopeIdSelect.innerHTML = '<option value="">Select ' + scopeType + '</option>';
            
            // Add options based on scope type
            if (scopeData[scopeType]) {
                scopeData[scopeType].forEach(function(item) {
                    const option = document.createElement('option');
                    option.value = item[Object.keys(item)[0]]; // Get the first key (ID)
                    option.textContent = item[Object.keys(item)[1]]; // Get the second key (Name)
                    scopeIdSelect.appendChild(option);
                });
            }
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
