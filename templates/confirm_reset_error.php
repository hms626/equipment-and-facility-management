<?php
// Simple shared template for confirmation errors
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Confirmation Error | EFMS</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Unable to Confirm Request</h1>
            <p class="text-gray-600 text-sm">
                <?= htmlspecialchars($errorMessage ?? 'There was a problem validating this confirmation link.') ?>
            </p>
        </div>

        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
            <p class="font-semibold mb-2">Why this might happen:</p>
            <ul class="list-disc list-inside space-y-1">
                <li>This confirmation link has expired (links are valid for 24 hours).</li>
                <li>The password reset request was already processed or cancelled.</li>
                <li>The link was copied incorrectly or has been tampered with.</li>
            </ul>
        </div>

        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-800 text-sm">
            <p class="font-semibold mb-2">What you can do:</p>
            <ul class="list-disc list-inside space-y-1">
                <li>Submit a new password reset request from the Forgot Password page.</li>
                <li>If you did not request a password reset, contact the administrator immediately.</li>
            </ul>
        </div>

        <div class="text-center mt-6 space-y-3">
            <!-- Use site-root paths so this works correctly when hosted under /auth/ -->
            <a href="/forgot_password.php" class="block w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors">
                Go to Forgot Password
            </a>
            <a href="/login.php" class="block text-gray-600 hover:text-gray-800 text-sm">
                Back to Login
            </a>
        </div>
    </div>
</body>
</html>


