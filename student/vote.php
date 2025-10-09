<?php
require_once '../includes/functions.php';
requireRole('STUDENT');

$page_title = 'Cast Your Vote';

$user = getCurrentUser();
$student_id = $user['student_id'];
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

if (!$election) {
    header('Location: dashboard.php');
    exit();
}

// Check if student is eligible
if (!checkEligibility($student_id, $election_id)) {
    header('Location: dashboard.php?error=not_eligible');
    exit();
}

// Check if student has already voted
if (hasVoted($student_id, $election_id)) {
    header('Location: dashboard.php?error=already_voted');
    exit();
}

// Check if election is active
$now = date('Y-m-d H:i:s');
if ($now < $election['start_time'] || $now > $election['end_time']) {
    header('Location: dashboard.php?error=election_closed');
    exit();
}

// Get approved candidates
$query = "SELECT c.*, s.first_name, s.last_name, s.profile_picture_path, s.general_cgpa
          FROM Candidates c
          JOIN Students s ON c.student_id = s.student_id
          WHERE c.election_id = :election_id AND c.is_approved = 1
          ORDER BY s.first_name";
$stmt = $conn->prepare($query);
$stmt->bindParam(':election_id', $election_id);
$stmt->execute();
$candidates = $stmt->fetchAll();

if (empty($candidates)) {
    header('Location: dashboard.php?error=no_candidates');
    exit();
}

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_id = intval($_POST['candidate_id']);
    $otp = sanitizeInput($_POST['otp']);
    
    // Verify OTP
    $query = "SELECT * FROM VoteAuthorizations 
              WHERE election_id = :election_id 
              AND voter_id = :voter_id 
              AND auth_code = :otp 
              AND is_used = 0 
              AND expires_at > NOW() 
              ORDER BY generated_at DESC 
              LIMIT 1";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->bindParam(':voter_id', $student_id);
    $stmt->bindParam(':otp', $otp);
    $stmt->execute();
    $auth = $stmt->fetch();
    
    if ($auth) {
        // Mark OTP as used
        $update_query = "UPDATE VoteAuthorizations SET is_used = 1, used_at = NOW() WHERE auth_id = :auth_id";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bindParam(':auth_id', $auth['auth_id']);
        $update_stmt->execute();
        
        // Record the vote
        $vote_query = "INSERT INTO Votes (election_id, voter_id, candidate_id, vote_timestamp) 
                       VALUES (:election_id, :voter_id, :candidate_id, NOW())";
        $vote_stmt = $conn->prepare($vote_query);
        $vote_stmt->bindParam(':election_id', $election_id);
        $vote_stmt->bindParam(':voter_id', $student_id);
        $vote_stmt->bindParam(':candidate_id', $candidate_id);
        
        if ($vote_stmt->execute()) {
            logActivity('VOTE_CAST', "Vote cast for candidate $candidate_id in election $election_id");
            header('Location: vote_success.php?election_id=' . $election_id);
            exit();
        } else {
            $error = 'Failed to record your vote. Please try again.';
        }
    } else {
        $error = 'Invalid or expired verification code.';
    }
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Election Header -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($election['title']); ?></h1>
                <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($election['position']); ?></p>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    <i class="fas fa-clock mr-1"></i>
                    Active
                </span>
                <p class="text-sm text-gray-500 mt-1">
                    Ends <?php echo formatDate($election['end_time'], 'M j, Y g:i A'); ?>
                </p>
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

    <!-- Voting Form -->
    <form method="POST" id="votingForm" class="space-y-6">
        <input type="hidden" name="election_id" value="<?php echo $election_id; ?>">
        
        <!-- Candidates Selection -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Select Your Candidate</h2>
            <div class="space-y-4">
                <?php foreach ($candidates as $candidate): ?>
                    <label class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition duration-200">
                        <input type="radio" name="candidate_id" value="<?php echo $candidate['candidate_id']; ?>" required
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300">
                        <div class="ml-4 flex-1">
                            <div class="flex items-center">
                                <img class="h-12 w-12 rounded-full object-cover" 
                                     src="<?php echo $candidate['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                                     alt="<?php echo htmlspecialchars($candidate['first_name']); ?>">
                                <div class="ml-4">
                                    <h3 class="text-lg font-medium text-gray-900">
                                        <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>
                                    </h3>
                                    <p class="text-sm text-gray-600">CGPA: <?php echo number_format($candidate['general_cgpa'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- OTP Verification -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Verify Your Identity</h2>
            <p class="text-gray-600 mb-4">Enter the verification code sent to your email to confirm your vote.</p>
            
            <div class="flex items-center space-x-4">
                <div class="flex-1">
                    <label for="otp" class="block text-sm font-medium text-gray-700 mb-2">Verification Code</label>
                    <input type="text" id="otp" name="otp" required maxlength="6"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-center text-lg font-mono tracking-widest"
                           placeholder="000000">
                </div>
                <div class="mt-6">
                    <button type="button" onclick="resendVoteOTP()" 
                            class="bg-gray-100 text-gray-700 px-4 py-3 rounded-lg hover:bg-gray-200 transition duration-200">
                        <i class="fas fa-redo mr-2"></i>Resend
                    </button>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end space-x-4">
            <a href="dashboard.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition duration-200">
                Cancel
            </a>
            <button type="submit" id="submitVote" 
                    class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition duration-200 font-medium">
                <i class="fas fa-vote-yea mr-2"></i>Submit Vote
            </button>
        </div>
    </form>
</div>

<script>
    // Auto-format OTP input
    document.getElementById('otp').addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    // Form submission with confirmation
    document.getElementById('votingForm').addEventListener('submit', function(e) {
        const candidateId = document.querySelector('input[name="candidate_id"]:checked');
        const otp = document.getElementById('otp').value;
        
        if (!candidateId) {
            e.preventDefault();
            alert('Please select a candidate');
            return;
        }
        
        if (!otp || otp.length !== 6) {
            e.preventDefault();
            alert('Please enter a valid 6-digit verification code');
            return;
        }
        
        if (!confirm('Are you sure you want to submit your vote? This action cannot be undone.')) {
            e.preventDefault();
        } else {
            // Show loading state
            const submitBtn = document.getElementById('submitVote');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
            submitBtn.disabled = true;
        }
    });

    function resendVoteOTP() {
        if (confirm('Resend verification code?')) {
            $.ajax({
                url: '../ajax/resend_vote_otp.php',
                method: 'POST',
                data: { 
                    election_id: <?php echo $election_id; ?>,
                    voter_id: '<?php echo $student_id; ?>'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showNotification('Verification code resent successfully', 'success');
                    } else {
                        showNotification('Failed to resend code. Please try again.', 'error');
                    }
                },
                error: function() {
                    showNotification('Failed to resend code. Please try again.', 'error');
                }
            });
        }
    }

    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
        }`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-${type === 'success' ? 'check' : 'times'}-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(function() {
            notification.style.transition = 'opacity 0.5s ease-out';
            notification.style.opacity = '0';
            setTimeout(function() {
                notification.remove();
            }, 500);
        }, 3000);
    }
</script>

<?php include '../includes/footer.php'; ?>
