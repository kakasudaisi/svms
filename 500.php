<?php
require_once 'includes/functions.php';

$page_title = 'Server Error';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-yellow-50 to-orange-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">
        <div class="bg-white rounded-2xl shadow-xl p-8 text-center">
            <!-- 500 Icon -->
            <div class="inline-flex items-center justify-center w-20 h-20 bg-yellow-100 rounded-full mb-6">
                <i class="fas fa-tools text-yellow-600 text-3xl"></i>
            </div>
            
            <!-- Error Message -->
            <h1 class="text-3xl font-bold text-gray-900 mb-4">500 - Server Error</h1>
            <p class="text-lg text-gray-600 mb-8">
                Something went wrong on our end. We're working to fix it.
            </p>
            
            <!-- Action Buttons -->
            <div class="space-y-3">
                <a href="index.php" class="w-full bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 transition duration-200 inline-block">
                    <i class="fas fa-home mr-2"></i>Go to Homepage
                </a>
                <a href="javascript:location.reload()" class="w-full bg-yellow-100 text-yellow-700 px-6 py-3 rounded-lg hover:bg-yellow-200 transition duration-200 inline-block">
                    <i class="fas fa-redo mr-2"></i>Try Again
                </a>
            </div>
        </div>
    </div>
</body>
</html>
