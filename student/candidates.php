<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Candidates';

$db = new Database();
$conn = $db->getConnection();

$election_id = $_GET['election_id'] ?? null;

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
          JOIN Elections e ON c.election_id = e.election_id
          WHERE c.is_approved = 1";
          
if ($election_id) {
    $query .= " AND c.election_id = :election_id";
}

$query .= " ORDER BY s.first_name";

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
                <h1 class="text-3xl font-bold text-gray-900">Candidates</h1>
                <p class="text-gray-600 mt-2">Meet the candidates running in the elections</p>
            </div>
        </div>
    </div>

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

    <!-- Candidates Grid -->
    <?php if (empty($candidates)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <i class="fas fa-users text-gray-400 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No Candidates Found</h3>
            <p class="text-gray-500">No candidates have been approved for the selected election yet.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($candidates as $candidate): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition duration-200">
                    <!-- Candidate Photo -->
                    <div class="text-center mb-4">
                        <img class="h-24 w-24 rounded-full object-cover mx-auto border-4 border-gray-100" 
                             src="<?php echo $candidate['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                             alt="<?php echo htmlspecialchars($candidate['first_name']); ?>">
                    </div>
                    
                    <!-- Candidate Info -->
                    <div class="text-center mb-4">
                        <h3 class="text-xl font-semibold text-gray-900">
                            <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>
                        </h3>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($candidate['email']); ?></p>
                    </div>
                    
                    <!-- Election Info -->
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <h4 class="font-medium text-gray-900 mb-2"><?php echo htmlspecialchars($candidate['election_title']); ?></h4>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($candidate['position']); ?></p>
                    </div>
                    
                    <!-- CGPA -->
                    <div class="flex items-center justify-center mb-4">
                        <div class="text-center">
                            <p class="text-sm text-gray-600">CGPA</p>
                            <p class="text-2xl font-bold text-primary-600"><?php echo number_format($candidate['general_cgpa'], 2); ?></p>
                        </div>
                    </div>
                    
                    <!-- Manifesto Link -->
                    <?php if ($candidate['manifesto_url']): ?>
                        <div class="text-center">
                            <a href="<?php echo htmlspecialchars($candidate['manifesto_url']); ?>" 
                               target="_blank" 
                               class="inline-flex items-center text-primary-600 hover:text-primary-700 text-sm font-medium">
                                <i class="fas fa-external-link-alt mr-2"></i>
                                View Manifesto
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
