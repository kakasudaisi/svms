<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Vote Submitted Successfully';

$election_id = $_GET['election_id'] ?? null;

if (!$election_id) {
    header('Location: dashboard.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get election details
$query = "SELECT * FROM Elections WHERE election_id = :election_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':election_id', $election_id);
$stmt->execute();
$election = $stmt->fetch();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Success Message -->
    <div class="max-w-2xl mx-auto text-center">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
            <!-- Success Icon -->
            <div class="inline-flex items-center justify-center w-20 h-20 bg-green-100 rounded-full mb-6">
                <i class="fas fa-check text-green-600 text-3xl"></i>
            </div>
            
            <!-- Success Message -->
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Vote Submitted Successfully!</h1>
            <p class="text-lg text-gray-600 mb-6">
                Thank you for participating in the <strong><?php echo htmlspecialchars($election['title']); ?></strong> election.
            </p>
            
            <!-- Election Details -->
            <div class="bg-gray-50 rounded-lg p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Election Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-left">
                    <div>
                        <p class="text-sm text-gray-600">Position</p>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($election['position']); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Voting Period</p>
                        <p class="font-medium text-gray-900">
                            <?php echo formatDate($election['start_time'], 'M j, Y g:i A'); ?> - 
                            <?php echo formatDate($election['end_time'], 'M j, Y g:i A'); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Next Steps -->
            <div class="bg-blue-50 rounded-lg p-6 mb-8">
                <h3 class="text-lg font-semibold text-blue-900 mb-2">What's Next?</h3>
                <ul class="text-left text-blue-800 space-y-2">
                    <li class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        Your vote has been securely recorded
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-clock mr-2"></i>
                        Results will be announced after the election closes
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-bell mr-2"></i>
                        You'll be notified when results are available
                    </li>
                </ul>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                <a href="dashboard.php" class="w-full sm:w-auto bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200 font-medium">
                    <i class="fas fa-tachometer-alt mr-2"></i>Back to Dashboard
                </a>
                <a href="results.php?election_id=<?php echo $election_id; ?>" class="w-full sm:w-auto bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition duration-200 font-medium">
                    <i class="fas fa-chart-bar mr-2"></i>View Results
                </a>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-500">
                <i class="fas fa-shield-alt mr-1"></i>
                Your vote is secure and anonymous. Thank you for participating in the democratic process!
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
