<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Application Submitted';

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
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Application Submitted Successfully!</h1>
            <p class="text-lg text-gray-600 mb-6">
                Your candidacy application for <strong><?php echo htmlspecialchars($election['title']); ?></strong> has been submitted.
            </p>
            
            <!-- Application Details -->
            <div class="bg-gray-50 rounded-lg p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Application Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-left">
                    <div>
                        <p class="text-sm text-gray-600">Position</p>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($election['position']); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Application Status</p>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            Pending Review
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Next Steps -->
            <div class="bg-blue-50 rounded-lg p-6 mb-8">
                <h3 class="text-lg font-semibold text-blue-900 mb-2">What Happens Next?</h3>
                <ul class="text-left text-blue-800 space-y-2">
                    <li class="flex items-center">
                        <i class="fas fa-clock mr-2"></i>
                        Your application will be reviewed by the administration
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        You'll be notified of the approval status via email
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-vote-yea mr-2"></i>
                        If approved, you'll appear as a candidate in the election
                    </li>
                </ul>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                <a href="dashboard.php" class="w-full sm:w-auto bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200 font-medium">
                    <i class="fas fa-tachometer-alt mr-2"></i>Back to Dashboard
                </a>
                <a href="candidates.php?election_id=<?php echo $election_id; ?>" class="w-full sm:w-auto bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 transition duration-200 font-medium">
                    <i class="fas fa-users mr-2"></i>View Candidates
                </a>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-500">
                <i class="fas fa-info-circle mr-1"></i>
                You can check your application status in your dashboard.
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
