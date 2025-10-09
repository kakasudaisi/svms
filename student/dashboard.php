<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Student Dashboard';

$user = getCurrentUser();
$student_id = $user['student_id'];

$db = new Database();
$conn = $db->getConnection();

// Get active elections for this student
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
          WHERE e.status = 'ACTIVE' OR (e.start_time <= NOW() AND e.end_time >= NOW())
          ORDER BY e.start_time DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$active_elections = $stmt->fetchAll();

// Filter elections where student is eligible
$eligible_elections = [];
foreach ($active_elections as $election) {
    if (checkEligibility($student_id, $election['election_id'])) {
        $eligible_elections[] = $election;
    }
}

// Get student's voting history
$query = "SELECT v.*, e.title, e.position 
          FROM Votes v
          JOIN Elections e ON v.election_id = e.election_id
          WHERE v.voter_id = :student_id
          ORDER BY v.vote_timestamp DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$voting_history = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-700 rounded-xl p-6 text-white mb-8">
        <div class="flex items-center">
            <div class="flex-shrink-0">
                <img class="h-16 w-16 rounded-full object-cover border-4 border-white" 
                     src="<?php echo $user['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                     alt="<?php echo htmlspecialchars($user['first_name']); ?>">
            </div>
            <div class="ml-4">
                <h1 class="text-2xl font-bold">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
                <p class="text-primary-100">Ready to make your voice heard in student elections?</p>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 rounded-lg">
                    <i class="fas fa-vote-yea text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Eligible Elections</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo count($eligible_elections); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 rounded-lg">
                    <i class="fas fa-check-circle text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Votes Cast</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo count($voting_history); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 rounded-lg">
                    <i class="fas fa-user-graduate text-purple-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Your CGPA</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($user['general_cgpa'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Elections -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-semibold text-gray-900">Active Elections</h2>
            <a href="elections.php" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                View All Elections
            </a>
        </div>

        <?php if (empty($eligible_elections)): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
                <i class="fas fa-vote-yea text-gray-400 text-4xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Active Elections</h3>
                <p class="text-gray-500">There are currently no elections you can participate in.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($eligible_elections as $election): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition duration-200">
                        <div class="flex items-start justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($election['title']); ?></h3>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($election['position']); ?></p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Active
                            </span>
                        </div>
                        
                        <div class="mb-4">
                            <p class="text-sm text-gray-600 mb-2">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                <?php echo htmlspecialchars($election['scope_name']); ?>
                            </p>
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-clock mr-2"></i>
                                Ends <?php echo formatDate($election['end_time'], 'M j, Y g:i A'); ?>
                            </p>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <?php if (hasVoted($student_id, $election['election_id'])): ?>
                                <span class="text-sm text-green-600 font-medium">
                                    <i class="fas fa-check-circle mr-1"></i>Voted
                                </span>
                            <?php else: ?>
                                <a href="vote.php?election_id=<?php echo $election['election_id']; ?>" 
                                   class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition duration-200 text-sm font-medium">
                                    <i class="fas fa-vote-yea mr-1"></i>Vote Now
                                </a>
                            <?php endif; ?>
                            
                            <a href="candidates.php?election_id=<?php echo $election['election_id']; ?>" 
                               class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                                View Candidates
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Voting History -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Your Voting History</h2>
        </div>
        
        <div class="p-6">
            <?php if (empty($voting_history)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-history text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">No voting history yet</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($voting_history as $vote): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                            <div>
                                <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($vote['title']); ?></h3>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($vote['position']); ?></p>
                            </div>
                            <div class="text-right">
                                <span class="text-sm text-green-600 font-medium">
                                    <i class="fas fa-check-circle mr-1"></i>Voted
                                </span>
                                <p class="text-xs text-gray-500 mt-1">
                                    <?php echo formatDate($vote['vote_timestamp'], 'M j, Y g:i A'); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
