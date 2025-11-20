<?php
session_start();
define('API_URL', 'http://localhost:5000');

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['cookie_file'])) {
    header("Location: ../login.php");
    exit();
}

// Redirect if not a student
if ($_SESSION['user']['role'] !== 'student') {
    header("Location: ../admin/dashboard.php");
    exit();
}

$cookieFile = $_SESSION['cookie_file'];
$userId = $_SESSION['user']['user_id'];

// Get user's borrowed books (all statuses)
$ch = curl_init(API_URL . "/api/users/{$userId}/borrows");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$borrowsResponse = curl_exec($ch);
curl_close($ch);

$borrows = [];
if (!empty($borrowsResponse)) {
    $borrowsData = json_decode($borrowsResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $borrows = $borrowsData;
    }
}

// Separate active and history
$activeBorrows = array_filter($borrows, fn($b) => $b['status'] === 'active');
$historyBorrows = array_filter($borrows, fn($b) => in_array($b['status'], ['returned', 'overdue']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books - MSEUF Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --secondary: #2c3e50;
            --bg-light: #f5f7fa;
            --bg-white: #ffffff;
            --text-dark: #1a202c;
            --text-muted: #718096;
            --border: #e2e8f0;
            --shadow: rgba(0, 0, 0, 0.05);
            --shadow-md: rgba(0, 0, 0, 0.1);
            --shadow-lg: rgba(0, 0, 0, 0.15);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --gradient-1: linear-gradient(135deg, #8f0000 0%, #6b0000 100%);
            --gradient-2: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        /* Header */
        .header {
            background: var(--gradient-1);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(143, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(10px);
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo-icon {
            font-size: 1.75rem;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        
        .user-info:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.625rem 1.25rem;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 0.625rem;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.25rem;
        }
        
        /* Navigation */
        .nav-bar {
            background: var(--bg-white);
            padding: 0 2rem;
            box-shadow: 0 2px 12px var(--shadow);
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        
        .nav-bar::-webkit-scrollbar {
            display: none;
        }
        
        .nav-link {
            padding: 1rem 1.25rem;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 600;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            font-size: 0.9rem;
        }
        
        .nav-link:hover {
            color: var(--primary);
            background: rgba(143, 0, 0, 0.05);
        }
        
        .nav-link.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: rgba(143, 0, 0, 0.05);
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
            animation: slideInDown 0.5s ease;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .page-title {
            font-size: 2.25rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-subtitle {
            color: var(--text-muted);
            font-size: 1.05rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px var(--shadow);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px var(--shadow-md);
        }
        
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 500;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            background: white;
            padding: 0.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px var(--shadow);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .tab {
            padding: 0.875rem 1.5rem;
            background: transparent;
            border: none;
            border-radius: 12px;
            color: var(--text-muted);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            font-size: 0.9rem;
        }
        
        .tab:hover {
            color: var(--primary);
            background: rgba(143, 0, 0, 0.05);
        }
        
        .tab.active {
            color: white;
            background: var(--gradient-1);
            box-shadow: 0 4px 12px rgba(143, 0, 0, 0.3);
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Book List */
        .book-list {
            display: grid;
            gap: 1.5rem;
        }
        
        .book-item {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 1.5rem;
            padding: 1.5rem;
            background: white;
            border: 1px solid var(--border);
            border-radius: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px var(--shadow);
        }
        
        .book-item:hover {
            box-shadow: 0 8px 24px var(--shadow-md);
            transform: translateY(-4px);
            border-color: var(--primary-light);
        }
        
        .book-cover {
            width: 120px;
            height: 160px;
            border-radius: 12px;
            overflow: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px var(--shadow-md);
            position: relative;
        }
        
        .book-cover::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.1) 100%);
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .book-info {
            flex: 1;
            min-width: 0;
        }
        
        .book-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }
        
        .book-author {
            color: var(--text-muted);
            margin-bottom: 1.25rem;
            font-size: 0.95rem;
        }
        
        .book-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.25rem;
        }
        
        .book-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
        }
        
        .meta-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .meta-value {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.95rem;
        }
        
        .book-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }
        
        /* Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        
        .badge-active {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .badge-overdue {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .badge-returned {
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
            color: #3730a3;
            border: 1px solid #a5b4fc;
        }
        
        /* Button */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: var(--gradient-1);
            color: white;
            box-shadow: 0 4px 12px rgba(143, 0, 0, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(143, 0, 0, 0.4);
        }
        
        .btn-secondary {
            background: var(--bg-light);
            color: var(--text-dark);
            border: 2px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: var(--border);
            border-color: var(--text-muted);
        }
        
        /* Alert */
        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            box-shadow: 0 4px 12px var(--shadow);
            animation: slideInDown 0.5s ease;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #fbbf24;
            color: #92400e;
        }
        
        .alert-icon {
            font-size: 1.75rem;
            flex-shrink: 0;
        }
        
        .alert-content {
            flex: 1;
        }
        
        .alert-content strong {
            display: block;
            font-size: 1.05rem;
            margin-bottom: 0.25rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.6;
            animation: float 3s ease-in-out infinite;
        }
        
        .empty-state-text {
            font-size: 1.15rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        /* Progress Bar */
        .progress-container {
            margin-top: 1rem;
        }
        
        .progress-bar {
            height: 10px;
            background: var(--bg-light);
            border-radius: 50px;
            overflow: hidden;
            margin-top: 0.5rem;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.06);
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981 0%, #3b82f6 100%);
            transition: width 0.5s ease;
            border-radius: 50px;
        }
        
        .progress-fill.warning {
            background: linear-gradient(90deg, #f59e0b 0%, #ef4444 100%);
        }
        
        /* Loading Spinner */
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                padding: 1.5rem;
            }
            
            .book-item {
                grid-template-columns: 100px 1fr;
                gap: 1rem;
            }
            
            .book-cover {
                width: 100px;
                height: 140px;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }
            
            .logo {
                font-size: 1.25rem;
            }
            
            .logo-text {
                display: none;
            }
            
            .user-name {
                display: none;
            }
            
            .logout-btn {
                padding: 0.625rem 1rem;
                font-size: 0.8rem;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .nav-bar {
                padding: 0 1rem;
            }
            
            .nav-link {
                padding: 1rem;
                font-size: 0.85rem;
            }
            
            .container {
                padding: 1rem;
            }
            
            .page-title {
                font-size: 1.75rem;
            }
            
            .page-subtitle {
                font-size: 0.9rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1.25rem;
            }
            
            .stat-icon {
                font-size: 1.5rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .book-item {
                grid-template-columns: 1fr;
                padding: 1.25rem;
            }
            
            .book-cover {
                width: 100%;
                height: 200px;
                margin: 0 auto;
            }
            
            .book-title {
                font-size: 1.15rem;
            }
            
            .book-meta {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .book-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .tabs {
                padding: 0.375rem;
                gap: 0.375rem;
            }
            
            .tab {
                padding: 0.75rem 1rem;
                font-size: 0.85rem;
            }
            
            .alert {
                padding: 1rem;
                flex-direction: column;
                text-align: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header-right {
                gap: 0.5rem;
            }
            
            .user-info {
                padding: 0.375rem 0.75rem;
            }
            
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <span class="logo-icon">📚</span>
                <span class="logo-text">MSEUF Library</span>
            </div>
        </div>
        <div class="header-right">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user']['first_name'], 0, 1)); ?>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user']['first_name'] . ' ' . $_SESSION['user']['last_name']); ?></div>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav class="nav-bar">
        <a href="dashboard.php" class="nav-link">
            🏠 Dashboard
        </a>
        <a href="catalog.php" class="nav-link">
            📚 Browse Books
        </a>
        <a href="my-books.php" class="nav-link active">
            📖 My Books
        </a>
        <a href="reservations.php" class="nav-link">
            📋 Reservations
        </a>
        <a href="fines.php" class="nav-link">
            💰 Fines
        </a>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">My Books</h1>
            <p class="page-subtitle">Manage your borrowed books and view your reading history</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📖</div>
                <div class="stat-value"><?php echo count($activeBorrows); ?></div>
                <div class="stat-label">Currently Borrowed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-value"><?php echo count($historyBorrows); ?></div>
                <div class="stat-label">Total Borrowed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-value">
                    <?php 
                    $overdueCount = 0;
                    foreach ($activeBorrows as $borrow) {
                        if (strtotime($borrow['due_date']) < time()) {
                            $overdueCount++;
                        }
                    }
                    echo $overdueCount;
                    ?>
                </div>
                <div class="stat-label">Overdue Books</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo count(array_filter($historyBorrows, fn($b) => $b['status'] === 'returned')); ?></div>
                <div class="stat-label">Returned Books</div>
            </div>
        </div>
        
        <!-- Overdue Alert -->
        <?php if ($overdueCount > 0): ?>
        <div class="alert alert-warning">
            <span class="alert-icon">⚠️</span>
            <div class="alert-content">
                <strong>You have <?php echo $overdueCount; ?> overdue book<?php echo $overdueCount > 1 ? 's' : ''; ?>!</strong>
                <div>Please return them as soon as possible to avoid additional fines.</div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('current')">
                📖 Currently Borrowed (<?php echo count($activeBorrows); ?>)
            </button>
            <button class="tab" onclick="switchTab('history')">
                📚 History (<?php echo count($historyBorrows); ?>)
            </button>
        </div>
        
        <!-- Currently Borrowed Tab -->
        <div id="current-tab" class="tab-content active">
            <?php if (count($activeBorrows) > 0): ?>
                <div class="book-list">
                    <?php foreach ($activeBorrows as $borrow): 
                        $dueDate = strtotime($borrow['due_date']);
                        $today = time();
                        $isOverdue = $dueDate < $today;
                        $daysLeft = ceil(($dueDate - $today) / (60 * 60 * 24));
                        $borrowDuration = 14;
                        $daysBorrowed = $borrowDuration - $daysLeft;
                        $progress = min(100, max(0, ($daysBorrowed / $borrowDuration) * 100));
                    ?>
                    <div class="book-item">
                        <div class="book-cover">
                            <?php if (!empty($borrow['cover_image'])): ?>
                                <img src="<?php echo htmlspecialchars($borrow['cover_image']); ?>" alt="Cover">
                            <?php else: ?>
                                📚
                            <?php endif; ?>
                        </div>
                        <div class="book-info">
                            <h3 class="book-title"><?php echo htmlspecialchars($borrow['title']); ?></h3>
                            <p class="book-author">by <?php echo htmlspecialchars($borrow['authors'] ?? 'Unknown'); ?></p>
                            
                            <div class="book-meta">
                                <div class="book-meta-item">
                                    <span class="meta-label">📅 Borrowed</span>
                                    <span class="meta-value"><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></span>
                                </div>
                                <div class="book-meta-item">
                                    <span class="meta-label">⏰ Due Date</span>
                                    <span class="meta-value"><?php echo date('M d, Y', strtotime($borrow['due_date'])); ?></span>
                                </div>
                                <div class="book-meta-item">
                                    <span class="meta-label">📊 Status</span>
                                    <span class="meta-value">
                                        <?php if ($isOverdue): ?>
                                            <span class="badge badge-overdue">⚠️ Overdue <?php echo abs($daysLeft); ?>d</span>
                                        <?php else: ?>
                                            <span class="badge badge-active">✓ Due in <?php echo $daysLeft; ?>d</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="progress-container">
                                <div class="meta-label">Time Remaining</div>
                                <div class="progress-bar">
                                    <div class="progress-fill <?php echo $progress > 80 ? 'warning' : ''; ?>" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="book-actions">
                                <button class="btn btn-primary" onclick="renewBook(<?php echo $borrow['transaction_id']; ?>)">
                                    🔄 Renew Book
                                </button>
                                <button class="btn btn-secondary" onclick="viewBookDetails(<?php echo $borrow['book_id']; ?>)">
                                    ℹ️ Details
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📚</div>
                    <div class="empty-state-text">You don't have any borrowed books</div>
                    <p style="margin-bottom: 1.5rem; color: var(--text-muted);">Start exploring our collection!</p>
                    <a href="catalog.php" class="btn btn-primary">Browse Books</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- History Tab -->
        <div id="history-tab" class="tab-content">
            <?php if (count($historyBorrows) > 0): ?>
                <div class="book-list">
                    <?php foreach ($historyBorrows as $borrow): ?>
                    <div class="book-item">
                        <div class="book-cover">
                            <?php if (!empty($borrow['cover_image'])): ?>
                                <img src="<?php echo htmlspecialchars($borrow['cover_image']); ?>" alt="Cover">
                            <?php else: ?>
                                📚
                            <?php endif; ?>
                        </div>
                        <div class="book-info">
                            <h3 class="book-title"><?php echo htmlspecialchars($borrow['title']); ?></h3>
                            <p class="book-author">by <?php echo htmlspecialchars($borrow['authors'] ?? 'Unknown'); ?></p>
                            
                            <div class="book-meta">
                                <div class="book-meta-item">
                                    <span class="meta-label">📅 Borrowed</span>
                                    <span class="meta-value"><?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?></span>
                                </div>
                                <div class="book-meta-item">
                                    <span class="meta-label">📅 Returned</span>
                                    <span class="meta-value">
                                        <?php echo $borrow['return_date'] ? date('M d, Y', strtotime($borrow['return_date'])) : 'N/A'; ?>
                                    </span>
                                </div>
                                <div class="book-meta-item">
                                    <span class="meta-label">📊 Status</span>
                                    <span class="meta-value">
                                        <span class="badge badge-returned">✓ Returned</span>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="book-actions">
                                <button class="btn btn-secondary" onclick="viewBookDetails(<?php echo $borrow['book_id']; ?>)">
                                    ℹ️ View Details
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📖</div>
                    <div class="empty-state-text">No borrowing history yet</div>
                    <p style="color: var(--text-muted);">Your past borrowed books will appear here</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            const clickedTab = event.target;
            
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            clickedTab.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById(tabName + '-tab').classList.add('active');
        }

        async function renewBook(transactionId) {
            if (!confirm('Are you sure you want to request a renewal for this book?')) {
                return;
            }

            const button = event.target;
            const originalContent = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner"></span> Processing...';

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/transactions/${transactionId}/renew`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    showNotification('success', result.message || 'Renewal request submitted successfully!');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('error', result.error || 'Failed to renew book');
                    button.disabled = false;
                    button.innerHTML = originalContent;
                }
            } catch (error) {
                showNotification('error', 'Network error: ' + error.message);
                button.disabled = false;
                button.innerHTML = originalContent;
            }
        }

        function viewBookDetails(bookId) {
            window.location.href = `catalog.php?book=${bookId}`;
        }

        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 100px;
                right: 20px;
                padding: 1rem 1.5rem;
                background: ${type === 'success' ? '#10b981' : '#ef4444'};
                color: white;
                border-radius: 12px;
                box-shadow: 0 8px 24px rgba(0,0,0,0.2);
                z-index: 1000;
                animation: slideIn 0.3s ease;
                font-weight: 600;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Add notification animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(400px);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>