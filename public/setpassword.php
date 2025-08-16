<?php
require_once '../config/config.php';



$error = '';
$sucess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $token = sanitizeInput($_POST['token']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password || empty($token))) {
        $error = 'Please fill in all fields.';
    } else {
        // Database connection
        $database = new Database();
        $pdo = $database->getConnection();
        
        try {
             // 1️⃣ Get user by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$userData) {
          $error = 'Invalid user.';
    }else{
 $userId = $userData['id'];

    // 2️⃣ Verify token
    $stmt = $pdo->prepare("SELECT * FROM email_tokens 
                        WHERE user_id = ? 
                        AND token = ? 
                        AND expires_at > NOW() 
                        AND used_at IS NULL");
    $stmt->execute([$userId, $token]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);


    if ($tokenData) {
        // Update user password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $update = $pdo->prepare("UPDATE users SET pwd_hash = ? WHERE email = ?");
        $update->execute([$hashedPassword, $email]);

        // Delete token
        $deleteToken = $pdo->prepare("DELETE FROM email_tokens WHERE user_id = ?");
        $deleteToken->execute([$userId]);

        $success = 'Password has been successfully reset. You can now log in.';
    } else {
        $error = 'Invalid or expired token.';
    }
    }

   
        } catch (PDOException $e) {
            $error = 'Set password failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Password - Internship Management System</title>
    <script src="../tailwind-cdn.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Logo and Header -->
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <div class="bg-blue-600 p-3 rounded-xl">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                </div>
                <h2 class="text-3xl font-bold text-gray-900 mb-2">Set Account Password</h2>
                <p class="text-gray-600">Set your password with token sent to your email</p>
            </div>

            <!-- Login Form -->
            <div class="bg-white rounded-2xl shadow-xl p-8">
                <?php if ($error): ?>
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                <?php if ($sucess): ?>
                    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                        <?php echo htmlspecialchars($sucess); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <input type="email" id="email" name="email" required 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="Enter your email">
                    </div>

                    <div>
                       <label for="token" class="block text-sm font-medium text-gray-700 mb-2">Token</label>
                        <input type="number" id="token" name="token" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                            placeholder="Enter your 6 digit token"
                            pattern="\d{6}"      
                            maxlength="6"        
                            inputmode="numeric">  

                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <input type="password" id="password" name="password" required 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="Enter your password">
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center">

                        </div>
                        <a href="login.php" class="text-sm text-blue-600 hover:text-blue-500">Back to login</a>
                    </div>

                    <button type="submit" 
                            class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition duration-200 font-medium">
                        Set Password
                    </button>
                </form>

               
            </div>

            <!-- Footer -->
            <div class="text-center">
                <p class="text-sm text-gray-600">
                    © 2025 Stevo Digital. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</body>
</html>

