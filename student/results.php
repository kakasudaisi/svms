<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Election Results';

$db = new Database();
$conn = $db->getConnection();

$election_id = $_GET['election_id'] ?? null;

// Get elections for filter
$elections_query = "SELECT * FROM Elections WHERE status = 'CLOSED' ORDER BY end_time DESC";
$elections_stmt = $conn->prepare($elections_query);
$elections_stmt->execute();
$elections = $elections_stmt->fetchAll();

$results = [];
$election = null;

if ($election_id) {
    // Get election details
    $query = "SELECT * FROM Elections WHERE election_id = :election_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->execute();
    $election = $stmt->fetch();
    
    if ($election) {
        // Get results
        $results = getElectionResults($election_id);
    }
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Election Results</h1>
                <p class="text-gray-600 mt-2">View results from completed elections</p>
            </div>
        </div>
    </div>

    <!-- Election Filter -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" class="flex items-end space-x-4">
            <div class="flex-1">
                <label for="election_id" class="block text-sm font-medium text-gray-700 mb-2">Select Election</label>
                <select id="election_id" name="election_id" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="">Select an election</option>
                    <?php foreach ($elections as $election_option): ?>
                        <option value="<?php echo $election_option['election_id']; ?>" 
                                <?php echo $election_id == $election_option['election_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($election_option['title']); ?> - 
                            <?php echo formatDate($election_option['end_time'], 'M j, Y'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                    <i class="fas fa-chart-bar mr-2"></i>View Results
                </button>
            </div>
        </form>
    </div>

    <!-- Results Display -->
    <?php if ($election && !empty($results)): ?>
        <div class="space-y-8">
            <!-- Election Header -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="text-center">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($election['title']); ?></h2>
                    <p class="text-lg text-gray-600"><?php echo htmlspecialchars($election['position']); ?></p>
                    <div class="mt-4 flex items-center justify-center space-x-6 text-sm text-gray-500">
                        <span>
                            <i class="fas fa-calendar mr-1"></i>
                            <?php echo formatDate($election['start_time'], 'M j, Y'); ?> - 
                            <?php echo formatDate($election['end_time'], 'M j, Y'); ?>
                        </span>
                        <span>
                            <i class="fas fa-users mr-1"></i>
                            <?php echo array_sum(array_column($results, 'vote_count')); ?> Total Votes
                        </span>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-6">Results</h3>
                
                <div class="space-y-4">
                    <?php 
                    $total_votes = array_sum(array_column($results, 'vote_count'));
                    $winner = $results[0] ?? null;
                    ?>
                    
                    <?php foreach ($results as $index => $candidate): ?>
                        <?php 
                        $percentage = $total_votes > 0 ? ($candidate['vote_count'] / $total_votes) * 100 : 0;
                        $is_winner = $index === 0 && $candidate['vote_count'] > 0;
                        ?>
                        <div class="relative">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg <?php echo $is_winner ? 'ring-2 ring-green-500 bg-green-50' : ''; ?>">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <img class="h-12 w-12 rounded-full object-cover" 
                                             src="<?php echo $candidate['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                                             alt="<?php echo htmlspecialchars($candidate['first_name']); ?>">
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-lg font-medium text-gray-900">
                                            <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>
                                            <?php if ($is_winner): ?>
                                                <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <i class="fas fa-crown mr-1"></i>Winner
                                                </span>
                                            <?php endif; ?>
                                        </h4>
                                        <p class="text-sm text-gray-600">Candidate #<?php echo $index + 1; ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-gray-900"><?php echo $candidate['vote_count']; ?></div>
                                    <div class="text-sm text-gray-600">votes</div>
                                    <div class="text-sm font-medium text-primary-600"><?php echo number_format($percentage, 1); ?>%</div>
                                </div>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="mt-2">
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-primary-600 h-2 rounded-full transition-all duration-500" 
                                         style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-primary-600 mb-2"><?php echo count($results); ?></div>
                    <div class="text-sm text-gray-600">Candidates</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-green-600 mb-2"><?php echo $total_votes; ?></div>
                    <div class="text-sm text-gray-600">Total Votes</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="text-3xl font-bold text-blue-600 mb-2">
                        <?php echo $winner ? number_format(($winner['vote_count'] / $total_votes) * 100, 1) : '0'; ?>%
                    </div>
                    <div class="text-sm text-gray-600">Winner's Share</div>
                </div>
            </div>
        </div>
        
    <?php elseif ($election_id && empty($results)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <i class="fas fa-chart-bar text-gray-400 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No Results Available</h3>
            <p class="text-gray-500">No candidates were approved for this election or no votes were cast.</p>
        </div>
        
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <i class="fas fa-vote-yea text-gray-400 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Select an Election</h3>
            <p class="text-gray-500">Choose an election from the dropdown above to view its results.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
