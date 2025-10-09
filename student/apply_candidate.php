<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Apply as Candidate';

$user = getCurrentUser();
$student_id = $user['student_id'];

$db = new Database();
$conn = $db->getConnection();

$election_id = $_GET['election_id'] ?? null;

if (!$election_id) {
    header('Location: dashboard.php');
    exit();
}

// Get election details
$query = "SELECT * FROM Elections WHERE election_id = :election_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':election_id', $election_id);
$stmt->execute();
$election = $stmt->fetch();

if (!$election) {
    header('Location: dashboard.php');
    exit();
}

// Check if student is eligible
if (!checkEligibility($student_id, $election_id)) {
    header('Location: dashboard.php?error=not_eligible');
    exit();
}

// Check if student has already applied
$query = "SELECT * FROM Candidates WHERE election_id = :election_id AND student_id = :student_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':election_id', $election_id);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$existing_application = $stmt->fetch();

if ($existing_application) {
    header('Location: dashboard.php?error=already_applied');
    exit();
}

// Check if election is still accepting applications
$now = date('Y-m-d H:i:s');
if ($now > $election['start_time']) {
    header('Location: dashboard.php?error=election_started');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $manifesto_url = sanitizeInput($_POST['manifesto_url']);
    
    // Check CGPA requirement
    if ($user['general_cgpa'] < $election['min_cgpa_required']) {
        $error = "Your CGPA (" . number_format($user['general_cgpa'], 2) . ") is below the required minimum (" . number_format($election['min_cgpa_required'], 2) . ")";
    } else {
        // Create candidate application
        $query = "INSERT INTO Candidates (election_id, student_id, manifesto_url, application_source, evaluation_status) 
                  VALUES (:election_id, :student_id, :manifesto_url, 'STUDENT_SELF_APPLY', 'PENDING')";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':election_id', $election_id);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':manifesto_url', $manifesto_url);
        
        if ($stmt->execute()) {
            logActivity('CANDIDATE_APPLIED', "Student $student_id applied for election $election_id");
            header('Location: application_success.php?election_id=' . $election_id);
            exit();
        } else {
            $error = 'Failed to submit application. Please try again.';
        }
    }
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Election Header -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Apply as Candidate</h1>
                <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($election['title']); ?> - <?php echo htmlspecialchars($election['position']); ?></p>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                    <i class="fas fa-user-plus mr-1"></i>
                    Application Open
                </span>
            </div>
        </div>
    </div>

    <!-- Error Message -->
    <?php if (isset($error)): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $error; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Eligibility Check -->
    <div class="bg-blue-50 rounded-xl p-6 mb-8">
        <h2 class="text-lg font-semibold text-blue-900 mb-4">Eligibility Check</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex items-center">
                <i class="fas fa-<?php echo $user['general_cgpa'] >= $election['min_cgpa_required'] ? 'check-circle text-green-600' : 'times-circle text-red-600'; ?> mr-3"></i>
                <div>
                    <p class="font-medium text-gray-900">CGPA Requirement</p>
                    <p class="text-sm text-gray-600">
                        Your CGPA: <?php echo number_format($user['general_cgpa'], 2); ?> 
                        (Required: <?php echo number_format($election['min_cgpa_required'], 2); ?>)
                    </p>
                </div>
            </div>
            <div class="flex items-center">
                <i class="fas fa-<?php echo $user['enrollment_status'] === 'Active' ? 'check-circle text-green-600' : 'times-circle text-red-600'; ?> mr-3"></i>
                <div>
                    <p class="font-medium text-gray-900">Enrollment Status</p>
                    <p class="text-sm text-gray-600"><?php echo $user['enrollment_status']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Application Form -->
    <form method="POST" class="space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Application Details</h2>
            
            <div class="mb-6">
                <label for="manifesto_url" class="block text-sm font-medium text-gray-700 mb-2">
                    Manifesto URL (Optional)
                </label>
                <input type="url" id="manifesto_url" name="manifesto_url"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                       placeholder="https://example.com/my-manifesto"
                       value="<?php echo isset($_POST['manifesto_url']) ? htmlspecialchars($_POST['manifesto_url']) : ''; ?>">
                <p class="text-sm text-gray-500 mt-1">Share your platform and vision with voters</p>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="font-medium text-gray-900 mb-2">Your Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600">Name</p>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Email</p>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Student ID</p>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($user['student_id']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Current CGPA</p>
                        <p class="font-medium text-gray-900"><?php echo number_format($user['general_cgpa'], 2); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Terms and Conditions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Terms and Conditions</h2>
            <div class="space-y-4">
                <div class="flex items-start">
                    <i class="fas fa-check-circle text-green-600 mr-3 mt-1"></i>
                    <p class="text-sm text-gray-700">
                        I understand that my application will be reviewed by the administration before approval.
                    </p>
                </div>
                <div class="flex items-start">
                    <i class="fas fa-check-circle text-green-600 mr-3 mt-1"></i>
                    <p class="text-sm text-gray-700">
                        I agree to conduct my campaign in a fair and respectful manner.
                    </p>
                </div>
                <div class="flex items-start">
                    <i class="fas fa-check-circle text-green-600 mr-3 mt-1"></i>
                    <p class="text-sm text-gray-700">
                        I understand that providing false information may result in disqualification.
                    </p>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end space-x-4">
            <a href="dashboard.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition duration-200">
                Cancel
            </a>
            <button type="submit" 
                    class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition duration-200 font-medium"
                    <?php echo $user['general_cgpa'] < $election['min_cgpa_required'] ? 'disabled' : ''; ?>>
                <i class="fas fa-paper-plane mr-2"></i>Submit Application
            </button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
