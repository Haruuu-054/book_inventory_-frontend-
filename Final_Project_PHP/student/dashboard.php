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

// Get user's borrowed books
$ch = curl_init(API_URL . "/api/users/{$userId}/borrows?status=active");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$borrowsResponse = curl_exec($ch);
curl_close($ch);

$activeBorrows = [];
if (!empty($borrowsResponse)) {
    $borrowsData = json_decode($borrowsResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $activeBorrows = $borrowsData;
    }
}

// Get user's reservations
$ch = curl_init(API_URL . "/api/users/{$userId}/reservations?status=pending");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$reservationsResponse = curl_exec($ch);
curl_close($ch);

$activeReservations = [];
if (!empty($reservationsResponse)) {
    $reservationsData = json_decode($reservationsResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $activeReservations = $reservationsData;
    }
}

// Get user's fines
$ch = curl_init(API_URL . "/api/users/{$userId}/fines");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$finesResponse = curl_exec($ch);
curl_close($ch);

$unpaidFines = [];
if (!empty($finesResponse)) {
    $finesData = json_decode($finesResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        // Filter for unpaid and partial fines only
        $unpaidFines = array_filter($finesData, function($fine) {
            return in_array($fine['status'], ['unpaid', 'partial']);
        });
    }
}

// Calculate total fines
$totalFines = 0;
foreach ($unpaidFines as $fine) {
    $totalFines += ($fine['amount'] - ($fine['amount_paid'] ?? 0));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Library - MSEUF Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --primary-gradient: linear-gradient(135deg, #8f0000 0%, #b30000 100%);
            --secondary: #2c3e50;
            --bg-main: #f5f7fa;
            --bg-white: #ffffff;
            --text-dark: #1a202c;
            --text-medium: #4a5568;
            --text-muted: #718096;
            --text-light: #a0aec0;
            --border: #e2e8f0;
            --border-light: #edf2f7;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 6px 20px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.15);
            --success: #10b981;
            --success-bg: #d1fae5;
            --success-text: #065f46;
            --warning: #f59e0b;
            --warning-bg: #fef3c7;
            --warning-text: #92400e;
            --danger: #ef4444;
            --danger-bg: #fee2e2;
            --danger-text: #991b1b;
            --info: #3b82f6;
            --info-bg: #dbeafe;
            --info-text: #1e40af;
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-main);
            color: var(--text-dark);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Header */
        .header {
            background: var(--primary-gradient);
            color: white;
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo-icon {
            font-size: 1.75rem;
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
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fff 0%, #f0f0f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }
        
        .user-name {
            font-weight: 500;
            font-size: 0.95rem;
            white-space: nowrap;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.65rem 1.25rem;
            border-radius: 50px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.65rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 1.25rem;
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle:hover {
            background: rgba(255, 255, 255, 0.25);
        }
        
        /* Navigation */
        .nav-bar {
            background: var(--bg-white);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 70px;
            z-index: 999;
        }
        
        .nav-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1.5rem;
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            scrollbar-width: none;
        }
        
        .nav-content::-webkit-scrollbar {
            display: none;
        }
        
        .nav-link {
            padding: 1rem 1.25rem;
            color: var(--text-medium);
            text-decoration: none;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            font-size: 0.95rem;
        }
        
        .nav-link:hover {
            color: var(--primary);
            background: rgba(143, 0, 0, 0.03);
            border-bottom-color: var(--primary-light);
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
            padding: 2rem 1.5rem;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }
        
        .greeting {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }
        
        .greeting-wave {
            display: inline-block;
            animation: wave 0.5s ease-in-out;
        }
        
        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(20deg); }
            75% { transform: rotate(-20deg); }
        }
        
        .page-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-white);
            padding: 1.75rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 1.25rem;
            transition: all 0.3s ease;
            border: 1px solid var(--border-light);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }
        
        .stat-card:hover::before {
            transform: scaleX(1);
        }
        
        .stat-icon {
            width: 64px;
            height: 64px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            flex-shrink: 0;
            position: relative;
        }
        
        .stat-icon::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: var(--radius-lg);
            opacity: 0.1;
        }
        
        .stat-icon-primary { color: var(--primary); }
        .stat-icon-primary::before { background: var(--primary); }
        
        .stat-icon-info { color: var(--info); }
        .stat-icon-info::before { background: var(--info); }
        
        .stat-icon-warning { color: var(--warning); }
        .stat-icon-warning::before { background: var(--warning); }
        
        .stat-content {
            flex: 1;
            min-width: 0;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
            line-height: 1;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        /* Card */
        .card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: var(--shadow-md);
        }
        
        .card-header {
            padding: 1.5rem 1.75rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(to bottom, #fafbfc 0%, #ffffff 100%);
        }
        
        .card-title {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .view-all-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .view-all-link:hover {
            color: var(--primary-light);
            gap: 0.5rem;
        }
        
        .card-body {
            padding: 1.75rem;
        }
        
        /* Book List */
        .book-list {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }
        
        .book-item {
            display: flex;
            gap: 1.25rem;
            padding: 1.25rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            transition: all 0.3s ease;
            background: var(--bg-white);
        }
        
        .book-item:hover {
            box-shadow: var(--shadow);
            transform: translateX(4px);
            border-color: var(--primary-light);
        }
        
        .book-cover {
            width: 80px;
            height: 110px;
            border-radius: var(--radius-sm);
            object-fit: cover;
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
            border: 2px solid var(--border-light);
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: var(--radius-sm);
        }
        
        .book-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .book-title {
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-dark);
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .book-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .book-meta-item {
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }
        
        .book-status {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: center;
            margin-top: auto;
        }
        
        /* Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.4rem 0.875rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        
        .badge-active {
            background: var(--success-bg);
            color: var(--success-text);
        }
        
        .badge-overdue {
            background: var(--danger-bg);
            color: var(--danger-text);
        }
        
        .badge-pending {
            background: var(--warning-bg);
            color: var(--warning-text);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3.5rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            opacity: 0.4;
            filter: grayscale(100%);
        }
        
        .empty-state-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--text-medium);
            margin-bottom: 0.5rem;
        }
        
        .empty-state-text {
            font-size: 0.95rem;
            color: var(--text-muted);
        }
        
        /* Alert */
        .alert {
            padding: 1.125rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            border: 1px solid;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-warning {
            background: var(--warning-bg);
            border-color: #fde68a;
            color: var(--warning-text);
        }
        
        .alert-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        .alert-content {
            flex: 1;
            line-height: 1.5;
        }
        
        .alert-content strong {
            font-weight: 700;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 0.875rem 1rem;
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
            
            .user-info {
                padding: 0.5rem;
                min-width: auto;
            }
            
            .logout-btn {
                padding: 0.65rem 1rem;
                font-size: 0.85rem;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .nav-bar {
                top: 60px;
            }
            
            .nav-content {
                padding: 0 1rem;
                gap: 0.5rem;
            }
            
            .nav-link {
                padding: 0.875rem 1rem;
                font-size: 0.9rem;
            }
            
            .container {
                padding: 1.5rem 1rem;
            }
            
            .page-header {
                margin-bottom: 1.5rem;
            }
            
            .greeting {
                font-size: 1.5rem;
            }
            
            .page-subtitle {
                font-size: 0.95rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1.5rem;
            }
            
            .stat-icon {
                width: 56px;
                height: 56px;
                font-size: 1.5rem;
            }
            
            .stat-value {
                font-size: 1.75rem;
            }
            
            .card-header {
                padding: 1.25rem 1.5rem;
                flex-wrap: wrap;
                gap: 0.75rem;
            }
            
            .card-body {
                padding: 1.5rem;
            }
            
            .book-item {
                flex-direction: column;
                gap: 1rem;
            }
            
            .book-cover {
                width: 100%;
                height: 200px;
            }
            
            .book-meta {
                gap: 0.75rem;
            }
            
            .alert {
                padding: 1rem;
                gap: 0.875rem;
            }
            
            .alert-icon {
                font-size: 1.25rem;
            }
        }
        
        @media (max-width: 480px) {
            .header-right {
                gap: 0.5rem;
            }
            
            .logout-btn {
                padding: 0.65rem 0.875rem;
            }
            
            .greeting {
                font-size: 1.35rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .stat-label {
                font-size: 0.8rem;
            }
            
            .card-title {
                font-size: 1rem;
            }
            
            .book-title {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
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
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>
    
    <!-- Navigation -->
    <nav class="nav-bar">
        <div class="nav-content">
            <a href="dashboard.php" class="nav-link active">
                <span>🏠</span> Dashboard
            </a>
            <a href="catalog.php" class="nav-link">
                <span>📚</span> Browse Books
            </a>
            <a href="my-books.php" class="nav-link">
                <span>📖</span> My Books
            </a>
            <a href="reservations.php" class="nav-link">
                <span>📋</span> Reservations
            </a>
            <a href="fines.php" class="nav-link">
                <span>💰</span> Fines
            </a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="container">
        <div class="page-header">
            <h1 class="greeting">
                <span class="greeting-wave">👋</span> Welcome back, <?php echo htmlspecialchars($_SESSION['user']['first_name']); ?>!
            </h1>
            <p class="page-subtitle">Here's an overview of your library activity</p>
        </div>
        
        <!-- Overdue Alert -->
        <?php 
        $overdueCount = 0;
        foreach ($activeBorrows as $borrow) {
            if (strtotime($borrow['due_date']) < time()) {
                $overdueCount++;
            }
        }
        if ($overdueCount > 0): ?>
        <div class="alert alert-warning">
            <span class="alert-icon">⚠️</span>
            <div class="alert-content">
                <strong>Attention Required!</strong>
                You have <?php echo $overdueCount; ?> overdue book<?php echo $overdueCount > 1 ? 's' : ''; ?>. Please return them as soon as possible to avoid additional fines.
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-primary">
                    <span>📖</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo count($activeBorrows); ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-icon-info">
                    <span>📋</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo count($activeReservations); ?></div>
                    <div class="stat-label">Active Reservations</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-icon-warning">
                    <span>💰</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value">₱<?php echo number_format($totalFines, 2); ?></div>
                    <div class="stat-label">Unpaid Fines</div>
                </div>
            </div>
        </div>
        
        <!-- Currently Borrowed Books -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span>📖</span> Currently Borrowed Books
                </h2>
                <a href="my-books.php" class="view-all-link">
                    View All <span>→</span>
                </a>
            </div>
            <div class="card-body">
                <?php if (count($activeBorrows) > 0): ?>
                    <div class="book-list">
                        <?php foreach (array_slice($activeBorrows, 0, 3) as $borrow): 
                            $isOverdue = strtotime($borrow['due_date']) < time();
                            $daysUntilDue = ceil((strtotime($borrow['due_date']) - time()) / (60 * 60 * 24));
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
                                <div class="book-title"><?php echo htmlspecialchars($borrow['title']); ?></div>
                                <div class="book-meta">
                                    <span class="book-meta-item">
                                        <span>📅</span> Borrowed: <?php echo date('M d, Y', strtotime($borrow['borrow_date'])); ?>
                                    </span>
                                    <span class="book-meta-item">
                                        <span>⏰</span> Due: <?php echo date('M d, Y', strtotime($borrow['due_date'])); ?>
                                    </span>
                                </div>
                                <div class="book-status">
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-overdue">
                                            <span>⚠️</span> Overdue by <?php echo abs($daysUntilDue); ?> day<?php echo abs($daysUntilDue) > 1 ? 's' : ''; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-active">
                                            <span>✓</span> Due in <?php echo $daysUntilDue; ?> day<?php echo $daysUntilDue > 1 ? 's' : ''; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📚</div>
                        <div class="empty-state-title">No Borrowed Books</div>
                        <div class="empty-state-text">You don't have any borrowed books at the moment. Visit the catalog to borrow books!</div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        
        <!-- Active Reservations -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span>📋</span> Active Reservations
                </h2>
                <a href="reservations.php" class="view-all-link">
                    View All <span>→</span>
                </a>
            </div>
            <div class="card-body">
                <?php if (count($activeReservations) > 0): ?>
                    <div class="book-list">
                        <?php foreach (array_slice($activeReservations, 0, 3) as $reservation): ?>
                        <div class="book-item">
                            <div class="book-cover">
                                <?php if (!empty($reservation['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($reservation['cover_image']); ?>" alt="Cover">
                                <?php else: ?>
                                    📚
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <div class="book-title"><?php echo htmlspecialchars($reservation['title']); ?></div>
                                <div class="book-meta">
                                    <span class="book-meta-item">
                                        <span>📅</span> Reserved: <?php echo date('M d, Y', strtotime($reservation['created_at'])); ?>
                                    </span>
                                    <span class="book-meta-item">
                                        <span>📊</span> Available: <?php echo $reservation['available_copies']; ?> <?php echo $reservation['available_copies'] > 1 ? 'copies' : 'copy'; ?>
                                    </span>
                                </div>
                                <div class="book-status">
                                    <span class="badge badge-pending">
                                        <span>⏳</span> Pending
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <div class="empty-state-title">No Active Reservations</div>
                        <div class="empty-state-text">You don't have any active reservations. Reserve books from the catalog!</div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>