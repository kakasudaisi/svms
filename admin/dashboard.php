<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$page_title = 'Admin Dashboard';

// Get dashboard statistics
$db = new Database();
$conn = $db->getConnection();

// Total students
$query = "SELECT COUNT(*) as total FROM Students WHERE is_active_voter = 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$total_students = $stmt->fetch()['total'];

// Total elections
$query = "SELECT COUNT(*) as total FROM Elections";
$stmt = $conn->prepare($query);
$stmt->execute();
$total_elections = $stmt->fetch()['total'];

// Active elections
$query = "SELECT COUNT(*) as total FROM Elections WHERE status = 'ACTIVE'";
$stmt = $conn->prepare($query);
$stmt->execute();
$active_elections = $stmt->fetch()['total'];

// Total votes cast today
$query = "SELECT COUNT(*) as total FROM Votes WHERE DATE(vote_timestamp) = CURDATE()";
$stmt = $conn->prepare($query);
$stmt->execute();
$votes_today = $stmt->fetch()['total'];

// Recent elections
$query = "SELECT * FROM Elections ORDER BY start_time DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->execute();
$recent_elections = $stmt->fetchAll();

// Recent activities
$query = "SELECT * FROM AuditLog ORDER BY log_timestamp DESC LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute();
$recent_activities = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="fade-in">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
        <p class="text-gray-600 mt-2">Welcome back! Here's what's happening with your elections.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 rounded-lg">
                    <i class="fas fa-user-graduate text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Students</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($total_students); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 rounded-lg">
                    <i class="fas fa-vote-yea text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Elections</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($total_elections); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 rounded-lg">
                    <i class="fas fa-clock text-yellow-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Active Elections</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($active_elections); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 rounded-lg">
                    <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Votes Today</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($votes_today); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Elections -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Recent Elections</h2>
                    <a href="elections.php" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                        View All
                    </a>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($recent_elections)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-vote-yea text-gray-400 text-4xl mb-4"></i>
                        <p class="text-gray-500">No elections found</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_elections as $election): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                <div>
                                    <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($election['title']); ?></h3>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($election['position']); ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        <?php 
                                        $status = getElectionStatus($election['start_time'], $election['end_time']);
                                        echo $status === 'ACTIVE' ? 'bg-green-100 text-green-800' : 
                                             ($status === 'PENDING' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800');
                                        ?>">
                                        <?php echo $status; ?>
                                    </span>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php echo formatDate($election['start_time'], 'M j, Y'); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Recent Activities</h2>
                    <a href="audit_log.php" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                        View All
                    </a>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($recent_activities)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-history text-gray-400 text-4xl mb-4"></i>
                        <p class="text-gray-500">No recent activities</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-<?php 
                                            echo strpos($activity['action_type'], 'LOGIN') !== false ? 'sign-in-alt' : 
                                                (strpos($activity['action_type'], 'VOTE') !== false ? 'vote-yea' : 'cog');
                                        ?> text-primary-600 text-sm"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($activity['action_type']); ?>
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        <?php echo formatDate($activity['log_timestamp'], 'M j, Y g:i A'); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mt-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="elections.php?action=create" class="flex items-center p-4 bg-primary-50 rounded-lg hover:bg-primary-100 transition duration-200">
                    <i class="fas fa-plus text-primary-600 text-xl mr-3"></i>
                    <span class="font-medium text-primary-700">Create Election</span>
                </a>
                <a href="candidates.php" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                    <i class="fas fa-users text-green-600 text-xl mr-3"></i>
                    <span class="font-medium text-green-700">Manage Candidates</span>
                </a>
                <a href="students.php" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition duration-200">
                    <i class="fas fa-user-graduate text-blue-600 text-xl mr-3"></i>
                    <span class="font-medium text-blue-700">View Students</span>
                </a>
                <a href="reports.php" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-200">
                    <i class="fas fa-chart-bar text-purple-600 text-xl mr-3"></i>
                    <span class="font-medium text-purple-700">Generate Reports</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
