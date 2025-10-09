<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Global Theme Styles -->
    <link rel="stylesheet" href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/student/') !== false) ? '../assets/css/theme.css' : 'assets/css/theme.css'; ?>">
    <!-- Custom Campus Management Styles -->
    <link rel="stylesheet" href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/student/') !== false) ? '../assets/css/campus-management.css' : 'assets/css/campus-management.css'; ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        success: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        },
                        warning: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            300: '#fcd34d',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                            900: '#78350f',
                        },
                        error: {
                            50: '#fef2f2',
                            100: '#fee2e2',
                            200: '#fecaca',
                            300: '#fca5a5',
                            400: '#f87171',
                            500: '#ef4444',
                            600: '#dc2626',
                            700: '#b91c1c',
                            800: '#991b1b',
                            900: '#7f1d1d',
                        }
                    },
                    fontFamily: {
                        'sans': ['Inter', 'system-ui', 'sans-serif'],
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease',
                        'slide-in': 'slideIn 0.3s ease',
                        'slide-out': 'slideOut 0.3s ease',
                        'float': 'float 20s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideIn: {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        slideOut: {
                            '0%': { transform: 'translateY(0)', opacity: '1' },
                            '100%': { transform: 'translateY(-20px)', opacity: '0' },
                        },
                        float: {
                            '0%, 100%': { transform: 'translateY(0px) rotate(0deg)', opacity: '0.3' },
                            '50%': { transform: 'translateY(-30px) rotate(180deg)', opacity: '0.1' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .sidebar-transition {
            transition: all 0.3s ease-in-out;
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php if (isLoggedIn()): ?>
    <!-- Navigation -->
    <nav class="bg-white shadow-lg border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <button id="sidebarToggle" class="lg:hidden p-2 rounded-md text-gray-600 hover:text-gray-900 hover:bg-gray-100">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="flex-shrink-0 flex items-center">
                        <h1 class="text-xl font-bold text-primary-600"><?php echo APP_NAME; ?></h1>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <!-- Notifications -->
                    <div class="relative">
                        <button class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-full">
                            <i class="fas fa-bell"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
                        </button>
                    </div>
                    
                    <!-- User Menu -->
                    <div class="relative">
                        <button id="userMenuButton" class="flex items-center space-x-2 p-2 text-gray-700 hover:bg-gray-100 rounded-lg">
                            <?php 
                            $user = getCurrentUser();
                            $profile_pic = $user['profile_picture_path'] ?? 'assets/images/default-avatar.png';
                            ?>
                            <img src="<?php echo $profile_pic; ?>" alt="Profile" class="h-8 w-8 rounded-full object-cover">
                            <span class="hidden md:block"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-user mr-2"></i>Profile
                            </a>
                            <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-cog mr-2"></i>Settings
                            </a>
                            <hr class="my-1">
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <i class="fas fa-sign-out-alt mr-2"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 sidebar-transition">
        <div class="flex flex-col h-full">
            <div class="flex items-center justify-center h-16 bg-primary-600 text-white">
                <i class="fas fa-vote-yea text-2xl mr-2"></i>
                <span class="text-lg font-semibold">SVMS</span>
            </div>
            
            <nav class="flex-1 px-4 py-6 space-y-2">
                <?php if ($_SESSION['user_role'] === 'ADMIN'): ?>
                <a href="admin/dashboard.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-tachometer-alt mr-3 w-5 text-center"></i>
                    Dashboard
                </a>
                <a href="admin/elections.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'elections.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-vote-yea mr-3 w-5 text-center"></i>
                    Elections
                </a>
                <a href="admin/candidates.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'candidates.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-users mr-3 w-5 text-center"></i>
                    Candidates
                </a>
                <a href="admin/students.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-user-graduate mr-3 w-5 text-center"></i>
                    Students
                </a>
                <a href="admin/campuses.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'campuses.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-building mr-3 w-5 text-center"></i>
                    Campuses
                </a>
                <a href="admin/reports.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-chart-bar mr-3 w-5 text-center"></i>
                    Reports
                </a>
                <a href="admin/settings.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-cog mr-3 w-5 text-center"></i>
                    Settings
                </a>
                <?php elseif ($_SESSION['user_role'] === 'STUDENT'): ?>
                <a href="student/dashboard.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-tachometer-alt mr-3 w-5 text-center"></i>
                    Dashboard
                </a>
                <a href="student/elections.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'elections.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-vote-yea mr-3 w-5 text-center"></i>
                    Elections
                </a>
                <a href="student/vote.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'vote.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-vote-yea mr-3 w-5 text-center"></i>
                    Vote
                </a>
                <a href="student/candidates.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'candidates.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-users mr-3 w-5 text-center"></i>
                    Candidates
                </a>
                <a href="student/results.php" class="flex items-center px-4 py-3 text-gray-600 hover:bg-primary-50 hover:text-primary-600 rounded-lg transition-all duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'results.php' ? 'bg-primary-50 text-primary-600 border-r-2 border-primary-600' : ''; ?>">
                    <i class="fas fa-chart-bar mr-3 w-5 text-center"></i>
                    Results
                </a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <!-- Overlay for mobile -->
    <div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden"></div>

    <!-- Main Content -->
    <div class="lg:ml-64">
        <main class="p-6">
    <?php endif; ?>
