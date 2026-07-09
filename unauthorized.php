<?php
/**
 * Unauthorized Access Page
 * BC-RESERVA – GDS Booking Simulator
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white rounded-lg shadow-md p-8 max-w-md w-full text-center">
        <h1 class="text-3xl font-bold text-red-600 mb-4">Access Denied</h1>
        <p class="text-gray-600 mb-6">You don't have permission to access this page.</p>
        <a href="login.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg inline-block">
            Go to Login
        </a>
    </div>
</body>
</html>

