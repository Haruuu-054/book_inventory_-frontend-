<?php
session_start();
define('API_URL', 'http://localhost:5000');

// Redirect if already logged in
if (isset($_SESSION['user']) && isset($_SESSION['cookie_file'])) {
    // Redirect based on user role
    if ($_SESSION['user']['role'] === 'student') {
        header("Location: student/dashboard.php");
    } else {
        header("Location: admin/dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        // Create a temporary file to store cookies
        $cookieFile = sys_get_temp_dir() . '/library_session_' . session_id() . '.txt';
        
        $ch = curl_init(API_URL . '/api/auth/login');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'email' => $email,
                'password' => $password
            ]),
            CURLOPT_COOKIEJAR => $cookieFile,  // Save cookies to file
            CURLOPT_COOKIEFILE => $cookieFile, // Read cookies from file
            CURLOPT_HEADER => true,             // Include headers in response
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        // Split headers and body
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        
        $data = json_decode($body, true);
        curl_close($ch);
        
        if ($httpCode === 200 && isset($data['user'])) {
            // Store user data in PHP session
            $_SESSION['user'] = $data['user'];
            
            // Store the cookie file path for future requests
            $_SESSION['cookie_file'] = $cookieFile;
            
            // Redirect based on user role
            $userRole = $data['user']['role'] ?? 'student';
            if ($userRole === 'student') {
                header("Location: student/dashboard.php");
            } else {
                // Admin, librarian, or any other role goes to admin dashboard
                header("Location: admin/dashboard.php");
            }
            exit();
        } else {
            $error = $data['error'] ?? 'Invalid email or password';
            // Clean up cookie file on failed login
            if (file_exists($cookieFile)) {
                unlink($cookieFile);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MSEUF Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --primary-lighter: #d32f2f;
            --secondary: #f5f7fa;
            --accent: #ff6b6b;
            --text-dark: #1a202c;
            --text-muted: #718096;
            --success: #48bb78;
            --border: #e2e8f0;
            --shadow: rgba(143, 0, 0, 0.12);
            --shadow-lg: rgba(143, 0, 0, 0.25);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html, body {
            width: 100%;
            height: 100%;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        /* Animated background elements */
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 15s ease-in-out infinite;
            z-index: 0;
        }
        
        body::after {
            content: '';
            position: fixed;
            bottom: -10%;
            left: -5%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 20s ease-in-out infinite reverse;
            z-index: 0;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) translateX(0px); }
            50% { transform: translateY(-30px) translateX(30px); }
        }
        
        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            width: 100%;
            max-width: 900px;
            height: auto;
            position: relative;
            z-index: 1;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.6s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-branding {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .login-branding::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: pulse 8s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.2); opacity: 0.3; }
        }
        
        .branding-content {
            position: relative;
            z-index: 1;
            text-align: center;
        }
        
        .brand-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }
        
        .brand-name {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }
        
        .brand-subtitle {
            font-size: 0.95rem;
            opacity: 0.9;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .brand-features {
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            margin-top: 2rem;
            text-align: left;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            opacity: 0.95;
        }
        
        .feature-icon {
            width: 24px;
            height: 24px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            flex-shrink: 0;
        }
        
        .login-form-container {
            background: white;
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .form-header {
            margin-bottom: 2rem;
        }
        
        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .form-subtitle {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .form-group-icon {
            font-size: 0.85rem;
            color: var(--primary);
        }
        
        .form-group input {
            width: 100%;
            padding: 0.95rem 1.25rem;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: var(--secondary);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(143, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .form-group input::placeholder {
            color: #cbd5e0;
        }
        
        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #c53030;
            padding: 1.1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 500;
            font-size: 0.9rem;
            border: 1px solid #fc8181;
            animation: shake 0.5s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }
        
        .btn-primary {
            width: 100%;
            padding: 1.05rem 1.25rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            box-shadow: 0 4px 15px rgba(143, 0, 0, 0.2);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s ease;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(143, 0, 0, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
        }
        
        .divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 2rem 0;
            color: var(--text-muted);
        }
        
        .divider-line {
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        
        .divider-text {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .demo-accounts {
            background: linear-gradient(135deg, var(--secondary) 0%, #f0f4f8 100%);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.25rem;
        }
        
        .demo-accounts-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .demo-account {
            background: white;
            padding: 0.9rem 1rem;
            border-radius: 10px;
            margin-bottom: 0.6rem;
            font-size: 0.85rem;
            color: var(--text-dark);
            font-family: 'Monaco', 'Courier New', monospace;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .demo-account:last-child {
            margin-bottom: 0;
        }
        
        .demo-account:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateX(6px);
            box-shadow: 0 4px 12px rgba(143, 0, 0, 0.2);
        }
        
        .demo-account-icon {
            font-size: 1rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }
            
            .login-branding {
                padding: 2.5rem;
                min-height: 280px;
            }
            
            .login-form-container {
                padding: 2.5rem;
            }
            
            .brand-features {
                gap: 0.8rem;
                margin-top: 1.5rem;
            }
            
            .feature {
                font-size: 0.85rem;
            }
        }
        
        @media (max-width: 480px) {
            .login-wrapper {
                margin: 0 -20px;
                border-radius: 16px;
            }
            
            .login-branding {
                padding: 2rem 1.5rem;
                min-height: 220px;
            }
            
            .login-form-container {
                padding: 1.75rem;
            }
            
            .brand-icon {
                font-size: 3rem;
                margin-bottom: 1rem;
            }
            
            .brand-name {
                font-size: 1.5rem;
            }
            
            .brand-features {
                display: none;
            }
            
            .form-title {
                font-size: 1.25rem;
            }
            
            .demo-account {
                padding: 0.75rem 0.9rem;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <!-- Branding Section -->
        <div class="login-branding">
            <div class="branding-content">
                <div class="brand-icon"><img src="assets/images/school_logo.png" style="width:120px;height:auto;border-radius:50%;display:block;margin:auto;" alt="School Logo">
</div>
                <div class="brand-name">MSEUF Library</div>
                <div class="brand-subtitle">Admin Portal</div>
                
                <div class="brand-features">
                    <div class="feature">
                        <div class="feature-icon">✓</div>
                        <span>Secure Access</span>
                    </div>
                    <div class="feature">
                        <div class="feature-icon">✓</div>
                        <span>Manage Library Resources</span>
                    </div>
                    <div class="feature">
                        <div class="feature-icon">✓</div>
                        <span>Track User Activity</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Form Section -->
        <div class="login-form-container">
            <div class="form-header">
                <div class="form-title">Welcome Back</div>
                <div class="form-subtitle">Sign in to your admin account</div>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope form-group-icon"></i>
                        Email Address
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="your@email.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock form-group-icon"></i>
                        Password
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="••••••••"
                        required
                    >
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>
            
            <div class="divider">
                <div class="divider-line"></div>
                <div class="divider-text">Demo Access</div>
                <div class="divider-line"></div>
            </div>
            
            <div class="demo-accounts">
                <div class="demo-accounts-title">
                    <i class="fas fa-info-circle"></i>
                    Test Credentials
                </div>
                <div class="demo-account" onclick="fillCredentials('euclibrarysystem@mseuf.edu.ph', 'admin123')">
                    <span class="demo-account-icon">👤</span>
                    euclibrarysystem@mseuf.edu.ph
                </div>
                <div class="demo-account" onclick="fillCredentials('admin@mseuf.edu.ph', 'admin123')">
                    <span class="demo-account-icon">👤</span>
                    admin@mseuf.edu.ph
                </div>
            </div>
        </div>
    </div>

    <script>
        function fillCredentials(email, password) {
            const emailField = document.getElementById('email');
            const passwordField = document.getElementById('password');
            
            emailField.value = email;
            passwordField.value = password;
            
            // Add animation
            [emailField, passwordField].forEach(field => {
                field.style.animation = 'none';
                setTimeout(() => {
                    field.style.animation = 'highlight 0.6s ease';
                }, 10);
            });
        }
        
        const style = document.createElement('style');
        style.textContent = `
            @keyframes highlight {
                0% { background-color: #fffacd; }
                100% { background-color: #f5f7fa; }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>