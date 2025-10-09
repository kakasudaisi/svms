<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Reports & Analytics';

$db = new Database();
$conn = $db->getConnection();

$election_id = $_GET['election_id'] ?? null;
$report_type = $_GET['type'] ?? 'overview';

// Get elections for filter
$elections_query = "SELECT * FROM Elections ORDER BY start_time DESC";
$elections_stmt = $conn->prepare($elections_query);
$elections_stmt->execute();
$elections = $elections_stmt->fetchAll();

// Get report data based on type
$report_data = [];

if ($election_id) {
    switch ($report_type) {
        case 'results':
            $query = "SELECT c.candidate_id, s.first_name, s.last_name, s.profile_picture_path,
                             COUNT(v.vote_id) as vote_count,
                             (SELECT COUNT(*) FROM Votes WHERE election_id = :election_id) as total_votes
                      FROM Candidates c
                      JOIN Students s ON c.student_id = s.student_id
                      LEFT JOIN Votes v ON c.candidate_id = v.candidate_id
                      WHERE c.election_id = :election_id AND c.is_approved = 1
                      GROUP BY c.candidate_id, s.first_name, s.last_name, s.profile_picture_path
                      ORDER BY vote_count DESC";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':election_id', $election_id);
            $stmt->execute();
            $report_data = $stmt->fetchAll();
            break;
            
        case 'voters':
            $query = "SELECT s.student_id, s.first_name, s.last_name, s.email, s.general_cgpa,
                             CASE WHEN v.vote_id IS NOT NULL THEN 'Voted' ELSE 'Not Voted' END as vote_status,
                             v.vote_timestamp
                      FROM Students s
                      LEFT JOIN Votes v ON s.student_id = v.voter_id AND v.election_id = :election_id
                      WHERE s.is_active_voter = 1
                      ORDER BY s.first_name";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':election_id', $election_id);
            $stmt->execute();
            $report_data = $stmt->fetchAll();
            break;
            
        case 'audit':
            $query = "SELECT al.*, 
                             CASE 
                                 WHEN al.user_id LIKE 'ST%' THEN CONCAT(s.first_name, ' ', s.last_name)
                                 ELSE CONCAT(st.first_name, ' ', st.last_name)
                             END as user_name
                      FROM AuditLog al
                      LEFT JOIN Students s ON al.user_id = s.student_id
                      LEFT JOIN Staff st ON al.user_id = st.staff_id
                      WHERE al.action_type LIKE '%ELECTION%' OR al.action_type LIKE '%VOTE%'
                      ORDER BY al.log_timestamp DESC
                      LIMIT 100";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $report_data = $stmt->fetchAll();
            break;
    }
}

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Reports & Analytics</h1>
                <p class="text-gray-600 mt-2">Generate detailed reports and analytics</p>
            </div>
        </div>
    </div>

    <!-- Report Filters -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" class="flex items-end space-x-4">
            <div class="flex-1">
                <label for="election_id" class="block text-sm font-medium text-gray-700 mb-2">Select Election</label>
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
            <div class="flex-1">
                <label for="type" class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                <select id="type" name="type" 
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                    <option value="results" <?php echo $report_type === 'results' ? 'selected' : ''; ?>>Election Results</option>
                    <option value="voters" <?php echo $report_type === 'voters' ? 'selected' : ''; ?>>Voter List</option>
                    <option value="audit" <?php echo $report_type === 'audit' ? 'selected' : ''; ?>>Audit Log</option>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200">
                    <i class="fas fa-chart-bar mr-2"></i>Generate Report
                </button>
            </div>
        </form>
    </div>

    <!-- Report Content -->
    <?php if ($election_id && $report_type !== 'overview'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">
                        <?php 
                        $titles = [
                            'results' => 'Election Results',
                            'voters' => 'Voter List',
                            'audit' => 'Audit Log'
                        ];
                        echo $titles[$report_type];
                        ?>
                    </h2>
                    <button onclick="exportReport()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-download mr-2"></i>Export
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <?php if ($report_type === 'results'): ?>
                    <!-- Results Report -->
                    <div class="space-y-6">
                        <?php foreach ($report_data as $index => $candidate): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <img class="h-12 w-12 rounded-full object-cover" 
                                             src="<?php echo $candidate['profile_picture_path'] ?: 'assets/images/default-avatar.png'; ?>" 
                                             alt="<?php echo htmlspecialchars($candidate['first_name']); ?>">
                                    </div>
                                    <div class="ml-4">
                                        <h3 class="text-lg font-medium text-gray-900">
                                            <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?>
                                        </h3>
                                        <p class="text-sm text-gray-600">Candidate #<?php echo $index + 1; ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-primary-600"><?php echo $candidate['vote_count']; ?></div>
                                    <div class="text-sm text-gray-600">
                                        <?php 
                                        $percentage = $candidate['total_votes'] > 0 ? ($candidate['vote_count'] / $candidate['total_votes']) * 100 : 0;
                                        echo number_format($percentage, 1); ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                <?php elseif ($report_type === 'voters'): ?>
                    <!-- Voters Report -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">CGPA</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vote Time</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($report_data as $voter): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($voter['first_name'] . ' ' . $voter['last_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($voter['email']); ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo number_format($voter['general_cgpa'], 2); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                <?php echo $voter['vote_status'] === 'Voted' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $voter['vote_status']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo $voter['vote_timestamp'] ? formatDate($voter['vote_timestamp'], 'M j, Y g:i A') : '-'; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                <?php elseif ($report_type === 'audit'): ?>
                    <!-- Audit Report -->
                    <div class="space-y-4">
                        <?php foreach ($report_data as $log): ?>
                            <div class="flex items-start space-x-3 p-4 bg-gray-50 rounded-lg">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-<?php 
                                            echo strpos($log['action_type'], 'LOGIN') !== false ? 'sign-in-alt' : 
                                                (strpos($log['action_type'], 'VOTE') !== false ? 'vote-yea' : 'cog');
                                        ?> text-primary-600 text-sm"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between">
                                        <p class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($log['action_type']); ?>
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            <?php echo formatDate($log['log_timestamp'], 'M j, Y g:i A'); ?>
                                        </p>
                                    </div>
                                    <p class="text-sm text-gray-600">
                                        User: <?php echo htmlspecialchars($log['user_name'] ?: 'System'); ?>
                                    </p>
                                    <?php if ($log['details']): ?>
                                        <p class="text-sm text-gray-500 mt-1">
                                            <?php echo htmlspecialchars($log['details']); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($report_type === 'overview'): ?>
        <!-- Overview Dashboard -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Election Statistics -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Election Statistics</h2>
                <div class="space-y-4">
                    <?php
                    $stats_query = "SELECT 
                        COUNT(*) as total_elections,
                        SUM(CASE WHEN status = 'ACTIVE' THEN 1 ELSE 0 END) as active_elections,
                        SUM(CASE WHEN status = 'CLOSED' THEN 1 ELSE 0 END) as closed_elections
                        FROM Elections";
                    $stats_stmt = $conn->prepare($stats_query);
                    $stats_stmt->execute();
                    $stats = $stats_stmt->fetch();
                    ?>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Total Elections</span>
                        <span class="font-semibold text-gray-900"><?php echo $stats['total_elections']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Active Elections</span>
                        <span class="font-semibold text-green-600"><?php echo $stats['active_elections']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Closed Elections</span>
                        <span class="font-semibold text-gray-600"><?php echo $stats['closed_elections']; ?></span>
                    </div>
                </div>
            </div>

            <!-- Voting Statistics -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Voting Statistics</h2>
                <div class="space-y-4">
                    <?php
                    $vote_stats_query = "SELECT 
                        COUNT(*) as total_votes,
                        COUNT(DISTINCT voter_id) as unique_voters,
                        COUNT(DISTINCT election_id) as elections_with_votes
                        FROM Votes";
                    $vote_stats_stmt = $conn->prepare($vote_stats_query);
                    $vote_stats_stmt->execute();
                    $vote_stats = $vote_stats_stmt->fetch();
                    ?>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Total Votes Cast</span>
                        <span class="font-semibold text-gray-900"><?php echo $vote_stats['total_votes']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Unique Voters</span>
                        <span class="font-semibold text-blue-600"><?php echo $vote_stats['unique_voters']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Elections with Votes</span>
                        <span class="font-semibold text-purple-600"><?php echo $vote_stats['elections_with_votes']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    function exportReport() {
        const electionId = document.getElementById('election_id').value;
        const reportType = document.getElementById('type').value;
        
        if (!electionId && reportType !== 'overview') {
            alert('Please select an election first');
            return;
        }
        
        window.open(`ajax/export_report.php?election_id=${electionId}&type=${reportType}`, '_blank');
    }
</script>

<?php include '../includes/footer.php'; ?>
