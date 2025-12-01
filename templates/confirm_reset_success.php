<?php
// Simple shared template for successful confirmation of password reset request
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Password Reset Request Confirmed | EFMS</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-green-50 via-white to-blue-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">
                <?php if (!empty($alreadyConfirmed)): ?>
                    Password Reset Already Confirmed
                <?php else: ?>
                    Password Reset Request Confirmed
                <?php endif; ?>
            </h1>
            <p class="text-gray-600 text-sm">
                <?php if (!empty($alreadyConfirmed)): ?>
                    You have already confirmed this password reset request.
                <?php else: ?>
                    Thank you for confirming your password reset request.
                <?php endif; ?>
            </p>
        </div>

        <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
            <p class="font-semibold mb-2">What happens next?</p>
            <ul class="list-disc list-inside space-y-1">
                <li>An administrator has been notified of your confirmed request.</li>
                <li>Once an admin approves it, your password will be reset.</li>
                <li>You will receive another email with a temporary password.</li>
                <li>Please change your password immediately after logging in.</li>
            </ul>
        </div>

        <div class="text-center mt-6 space-y-3">
            <!-- Use site-root paths so this works correctly when hosted under /auth/ -->
            <a href="/login.php" class="block w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors">
                Go to Login
            </a>
            <a href="/forgot_password.php" class="block text-gray-600 hover:text-gray-800 text-sm">
                Need to submit another request?
            </a>
        </div>
    </div>
</body>
</html>


