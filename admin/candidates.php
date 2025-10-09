<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Candidates Management';

$db = new Database();
$conn = $db->getConnection();

$election_id = $_GET['election_id'] ?? null;
$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'approve') {
        $candidate_id = intval($_POST['candidate_id']);
        $evaluation_status = sanitizeInput($_POST['evaluation_status']);
        
        $query = "UPDATE Candidates SET evaluation_status = :status WHERE candidate_id = :candidate_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':status', $evaluation_status);
        $stmt->bindParam(':candidate_id', $candidate_id);
        
        if ($stmt->execute()) {
            logActivity('CANDIDATE_EVALUATED', "Candidate $candidate_id status updated to $evaluation_status");
            header('Location: candidates.php?success=updated');
            exit();
        }
    }
}

// Get elections for filter
$elections_query = "SELECT * FROM Elections ORDER BY start_time DESC";
$elections_stmt = $conn->prepare($elections_query);
$elections_stmt->execute();
$elections = $elections_stmt->fetchAll();

// Get candidates
$query = "SELECT c.*, s.first_name, s.last_name, s.email, s.profile_picture_path, s.general_cgpa,
                 e.title as election_title, e.position, e.min_cgpa_required
          FROM Candidates c
          JOIN Students s ON c.student_id = s.student_id
          JOIN Elections e ON c.election_id = e.election_id";
          
if ($election_id) {
    $query .= " WHERE c.election_id = :election_id";
}

$query .= " ORDER BY c.evaluation_status, s.first_name";

$stmt = $conn->prepare($query);
if ($election_id) {
    $stmt->bindParam(':election_id', $election_id);
}
$stmt->execute();
$candidates = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Candidates Management</h1>
                <p class="text-gray-600 mt-2">Review and approve candidate applications</p>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 alert-auto-hide">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                Candidate status updated successfully!
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" class="flex items-center space-x-4">
            <div class="flex-1">
                <label for="election_id" class="block text-sm font-medium text-gray-700 mb-2">Filter by Election</label>
                <select id="election_id" name="election_id" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="">All Elections</option>
                    <?php foreach ($elections as $election): ?>
                        <option value="<?php echo $election['election_id']; ?>" 
                                <?php echo $election_id == $election['election_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($election['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mt-6">
                <button type="submit" class="bg-primary-600 text-white px-4 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Candidates List -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">
                Candidates 
                <?php if ($election_id): ?>
                    for <?php echo htmlspecialchars($candidates[0]['election_title'] ?? 'Selected Election'); ?>
                <?php endif; ?>
            </h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Candidate</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Election</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CGPA</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($candidates as $candidate): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <img class="h-10 w-10 rounded-full object-cover" 
                                             src="<?php echo $candidate['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                                             alt="<?php echo htmlspecialchars($candidate['first_name']); ?>">
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($candidate['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($candidate['election_title']); ?></div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($candidate['position']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo number_format($candidate['general_cgpa'], 2); ?></div>
                                <div class="text-sm text-gray-500">Required: <?php echo number_format($candidate['min_cgpa_required'], 2); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                $status = $candidate['evaluation_status'];
                                $statusColors = [
                                    'PENDING' => 'bg-yellow-100 text-yellow-800',
                                    'APPROVED' => 'bg-green-100 text-green-800',
                                    'GCGPA_FAIL' => 'bg-red-100 text-red-800',
                                    'DISQUALIFIED' => 'bg-gray-100 text-gray-800'
                                ];
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $statusColors[$status]; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <?php if ($status === 'PENDING'): ?>
                                        <button onclick="openEvaluationModal(<?php echo $candidate['candidate_id']; ?>, '<?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>')" 
                                                class="text-primary-600 hover:text-primary-900">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                    <a href="candidate_details.php?id=<?php echo $candidate['candidate_id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Evaluation Modal -->
<div id="evaluationModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Evaluate Candidate</h3>
                <button onclick="closeEvaluationModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="evaluationForm">
                <input type="hidden" name="candidate_id" id="modal_candidate_id">
                <input type="hidden" name="action" value="approve">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Candidate</label>
                    <p id="modal_candidate_name" class="text-gray-900"></p>
                </div>
                
                <div class="mb-6">
                    <label for="evaluation_status" class="block text-sm font-medium text-gray-700 mb-2">Evaluation Status</label>
                    <select id="evaluation_status" name="evaluation_status" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <option value="APPROVED">Approve</option>
                        <option value="GCGPA_FAIL">Reject - CGPA Insufficient</option>
                        <option value="DISQUALIFIED">Disqualify</option>
                    </select>
                </div>
                
                <div class="flex items-center justify-end space-x-4">
                    <button type="button" onclick="closeEvaluationModal()" 
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEvaluationModal(candidateId, candidateName) {
        document.getElementById('modal_candidate_id').value = candidateId;
        document.getElementById('modal_candidate_name').textContent = candidateName;
        document.getElementById('evaluationModal').classList.remove('hidden');
    }

    function closeEvaluationModal() {
        document.getElementById('evaluationModal').classList.add('hidden');
    }

    // Close modal when clicking outside
    document.getElementById('evaluationModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEvaluationModal();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
