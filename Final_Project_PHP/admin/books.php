<?php
session_start();
define('API_URL', 'http://localhost:5000');

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['cookie_file'])) {
    header("Location: ../login.php");
    exit();
}

$cookieFile = $_SESSION['cookie_file'];

// Verify session with backend
$ch = curl_init(API_URL . '/api/auth/me');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    if (file_exists($cookieFile)) {
        unlink($cookieFile);
    }
    unset($_SESSION['user'], $_SESSION['cookie_file']);
    header("Location: ../login.php");
    exit();
}

// Get books
$ch = curl_init(API_URL . '/api/books');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$booksResponse = curl_exec($ch);
curl_close($ch);

$books = [];
if (!empty($booksResponse)) {
    $booksData = json_decode($booksResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $books = $booksData;
    }
}

// Get categories for dropdown
$ch = curl_init(API_URL . '/api/categories');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$categoriesResponse = curl_exec($ch);
curl_close($ch);

$categories = [];
if (!empty($categoriesResponse)) {
    $categoriesData = json_decode($categoriesResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $categories = $categoriesData;
    }
}

// Get publishers for dropdown
$ch = curl_init(API_URL . '/api/publishers');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$publishersResponse = curl_exec($ch);
curl_close($ch);

$publishers = [];
if (!empty($publishersResponse)) {
    $publishersData = json_decode($publishersResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $publishers = $publishersData;
    }
}

// Get authors for dropdown
$ch = curl_init(API_URL . '/api/authors');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$authorsResponse = curl_exec($ch);
curl_close($ch);

$authors = [];
if (!empty($authorsResponse)) {
    $authorsData = json_decode($authorsResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $authors = $authorsData;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books Management - MSEUF Library</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --primary-gradient: linear-gradient(135deg, #8f0000 0%, #6b0000 100%);
            --secondary: #2c3e50;
            --bg-main: #f0f2f5;
            --bg-white: #ffffff;
            --text-dark: #1a202c;
            --text-muted: #718096;
            --border: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.12);
            --shadow-xl: 0 20px 60px rgba(0, 0, 0, 0.15);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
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
        }
        
        /* Header */
        .header {
            background: var(--bg-white);
            color: var(--text-dark);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border);
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .logo img {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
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
            background: var(--bg-main);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .user-info:hover {
            background: #e8eaed;
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: var(--shadow-sm);
        }
        
        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-dark);
        }
        
        .logout-btn {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 0.65rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        /* Layout */
        .container {
            display: flex;
            min-height: calc(100vh - 74px);
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--bg-white);
            padding: 1.5rem 0;
            box-shadow: var(--shadow-sm);
            border-right: 1px solid var(--border);
        }
        
        .sidebar-section {
            margin-bottom: 2rem;
            padding: 0 1rem;
        }
        
        .sidebar-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
            letter-spacing: 1px;
            padding: 0 0.75rem;
        }
        
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.875rem 0.75rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.25s ease;
            border-radius: 10px;
            margin-bottom: 0.25rem;
            font-weight: 500;
            font-size: 0.9rem;
            position: relative;
        }
        
        .sidebar a:hover {
            background: var(--bg-main);
            color: var(--primary);
            transform: translateX(4px);
        }
        
        .sidebar a.active {
            background: var(--primary-gradient);
            color: white;
            font-weight: 600;
            box-shadow: var(--shadow-md);
        }
        
        .sidebar a.active .sidebar-icon {
            transform: scale(1.1);
        }
        
        .sidebar-icon {
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            background: var(--bg-main);
        }
        
        .page-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-white);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.625rem;
            box-shadow: var(--shadow-sm);
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        .btn-warning:hover {
            background: #d97706;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        /* Filters */
        .filters {
            background: var(--bg-white);
            padding: 1.75rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            display: flex;
            gap: 1.25rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: var(--bg-white);
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }
        
        /* Card */
        .card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            border: 1px solid var(--border);
        }
        
        /* Table */
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table thead {
            background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);
        }
        
        .data-table th {
            padding: 1.125rem 1.75rem;
            text-align: left;
            font-weight: 700;
            color: var(--text-muted);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 2px solid var(--border);
        }
        
        .data-table td {
            padding: 1.25rem 1.75rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-dark);
            font-size: 0.9rem;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: #fafbfc;
            transform: scale(1.005);
        }
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.4rem 0.875rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            gap: 0.375rem;
        }
        
        .badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        
        .badge-available {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-low {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-out {
            background: #fee2e2;
            color: #991b1b;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s ease;
            color: white;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
            padding: 20px;
            backdrop-filter: blur(4px);
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 920px;
            max-height: 90vh;
            overflow-y: auto;
            margin: auto;
            box-shadow: var(--shadow-xl);
            animation: modalSlideIn 0.3s ease;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: white;
            z-index: 10;
            border-radius: 20px 20px 0 0;
        }
        
        .modal-title {
            font-size: 1.75rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .modal-close {
            background: var(--bg-main);
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            transition: all 0.2s ease;
        }
        
        .modal-close:hover {
            background: var(--border);
            color: var(--text-dark);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .form-section-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border);
            display: flex;
            align-items: center;
            gap: 0.625rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-size: 0.875rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }
        
        .form-group small {
            display: block;
            margin-top: 0.375rem;
            color: var(--text-muted);
            font-size: 0.8rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
        }
        
        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            position: sticky;
            bottom: 0;
            background: white;
            border-radius: 0 0 20px 20px;
        }
        
        /* Authors Selection */
        .authors-select-container {
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1rem;
            max-height: 200px;
            overflow-y: auto;
            background: var(--bg-main);
        }
        
        .author-checkbox {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            padding: 0.625rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            transition: all 0.2s;
            background: white;
        }
        
        .author-checkbox:hover {
            background: rgba(143, 0, 0, 0.05);
        }
        
        .author-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
        }
        
        .author-checkbox label {
            margin: 0;
            font-weight: 500;
            cursor: pointer;
            flex: 1;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
            filter: grayscale(1);
        }
        
        .empty-state-text {
            font-size: 1rem;
            font-weight: 500;
        }
        
        /* Book Cover Preview */
        .cover-preview {
            width: 120px;
            height: 160px;
            border: 2px dashed var(--border);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: 0.75rem;
            background: var(--bg-main);
            transition: all 0.3s ease;
        }
        
        .cover-preview:hover {
            border-color: var(--primary);
        }
        
        .cover-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--bg-main);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card, .filters, .page-header {
            animation: fadeInUp 0.5s ease forwards;
        }
        
        .filters { animation-delay: 0.1s; }
        .card { animation-delay: 0.2s; }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 220px;
            }
            
            .main-content {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }
            
            .logo {
                font-size: 1.15rem;
            }
            
            .user-name {
                display: none;
            }
            
            .sidebar {
                display: none;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
                padding: 1.5rem;
            }
            
            .filters {
                flex-direction: column;
                padding: 1.25rem;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .form-row,
            .form-row-3 {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                max-width: 100%;
                border-radius: 16px;
            }
            
            .modal-header,
            .modal-body,
            .modal-footer {
                padding: 1.5rem;
            }
            
            .data-table th,
            .data-table td {
                padding: 1rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="../assets/images/school_logo.png" alt="MSEUF Logo">
                <span>MSEUF Library</span>
            </div>
        </div>
        <div class="header-right">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user']['first_name'], 0, 1)); ?>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user']['first_name'] . ' ' . $_SESSION['user']['last_name']); ?></div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-section">
                <div class="sidebar-title">Main Menu</div>
                <a href="dashboard.php">
                    <span class="sidebar-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="books.php" class="active">
                    <span class="sidebar-icon">📚</span>
                    <span>Books</span>
                </a>
                <a href="users.php">
                    <span class="sidebar-icon">👥</span>
                    <span>Borrowers</span>
                </a>
                <a href="transactions.php">
                    <span class="sidebar-icon">📖</span>
                    <span>Transactions</span>
                </a>
            </div>
            
            <div class="sidebar-section">
                <div class="sidebar-title">Management</div>
                <a href="reservations.php">
                    <span class="sidebar-icon">📋</span>
                    <span>Reservations</span>
                </a>
            </div>
            
            <div class="sidebar-section">
                <div class="sidebar-title">Library Data</div>
                <a href="authors.php">
                    <span class="sidebar-icon">✍️</span>
                    <span>Authors</span>
                </a>
                <a href="categories.php">
                    <span class="sidebar-icon">🗂️</span>
                    <span>Categories</span>
                </a>
                <a href="publishers.php">
                    <span class="sidebar-icon">🏢</span>
                    <span>Publishers</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Books Management</h1>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    <span>Add Book</span>
                </button>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Search</label>
                    <input type="text" id="searchInput" placeholder="Search by title, ISBN, or author..." onkeyup="filterBooks()">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-folder"></i> Category</label>
                    <select id="categoryFilter" onchange="filterBooks()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-check-circle"></i> Availability</label>
                    <select id="availabilityFilter" onchange="filterBooks()">
                        <option value="">All Books</option>
                        <option value="available">Available</option>
                        <option value="low">Low Stock</option>
                        <option value="out">Out of Stock</option>
                    </select>
                </div>
            </div>

            <!-- Books Table -->
            <div class="card">
                <div class="table-responsive">
                    <table class="data-table" id="booksTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>ISBN</th>
                                <th>Authors</th>
                                <th>Category</th>
                                <th>Publisher</th>
                                <th>Total Copies</th>
                                <th>Available</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($books) > 0): ?>
                                <?php foreach ($books as $book): 
                                    $available = $book['available_copies'] ?? 0;
                                    $total = $book['total_copies'] ?? 0;
                                    $status = $available == 0 ? 'out' : ($available <= 2 ? 'low' : 'available');
                                ?>
                                <tr data-category="<?php echo $book['category_id'] ?? ''; ?>" data-available="<?php echo $available; ?>">
                                    <td><strong>#<?php echo $book['book_id']; ?></strong></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                        <?php if (!empty($book['subtitle'])): ?>
                                            <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($book['subtitle']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($book['isbn'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($book['authors'] ?? 'Unknown'); ?></td>
                                    <td><?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></td>
                                    <td><?php echo htmlspecialchars($book['publisher_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo $total; ?></td>
                                    <td><?php echo $available; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $status; ?>">
                                            <?php 
                                                if ($status == 'out') echo 'Out of Stock';
                                                elseif ($status == 'low') echo 'Low Stock';
                                                else echo 'Available';
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn btn-warning" onclick='editBook(<?php echo json_encode($book); ?>)'>
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="action-btn btn-danger" onclick="deleteBook(<?php echo $book['book_id']; ?>)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">📚</div>
                                            <div class="empty-state-text">No books found</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Book Modal -->
    <div class="modal" id="bookModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Book</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form id="bookForm" onsubmit="saveBook(event)">
                <div class="modal-body">
                    <input type="hidden" id="bookId">
                    
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-book"></i>
                            Basic Information
                        </h3>
                        
                        <div class="form-group">
                            <label>Title *</label>
                            <input type="text" id="title" required placeholder="Enter book title">
                        </div>
                        
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input type="text" id="subtitle" placeholder="Enter subtitle (optional)">
                        </div>
                        
                        <div class="form-row-3">
                            <div class="form-group">
                                <label>ISBN</label>
                                <input type="text" id="isbn" placeholder="ISBN-10">
                            </div>
                            <div class="form-group">
                                <label>ISBN-13</label>
                                <input type="text" id="isbn13" placeholder="ISBN-13">
                            </div>
                            <div class="form-group">
                                <label>Edition</label>
                                <input type="text" id="edition" placeholder="e.g., 1st, 2nd">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Authors & Classification -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-user-edit"></i>
                            Authors & Classification
                        </h3>
                        
                        <div class="form-group">
                            <label>Authors *</label>
                            <div class="authors-select-container" id="authorsContainer">
                                <?php foreach ($authors as $author): ?>
                                    <div class="author-checkbox">
                                        <input type="checkbox" 
                                               name="author_ids[]" 
                                               value="<?php echo $author['author_id']; ?>" 
                                               id="author_<?php echo $author['author_id']; ?>">
                                        <label for="author_<?php echo $author['author_id']; ?>">
                                            <?php echo htmlspecialchars(($author['first_name'] ?? '') . ' ' . ($author['last_name'] ?? '')); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small>Select one or more authors</small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Category *</label>
                                <select id="categoryId" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['category_id']; ?>">
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Publisher</label>
                                <select id="publisherId">
                                    <option value="">Select Publisher</option>
                                    <?php foreach ($publishers as $pub): ?>
                                        <option value="<?php echo $pub['publisher_id']; ?>">
                                            <?php echo htmlspecialchars($pub['publisher_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Publication Details -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-calendar-alt"></i>
                            Publication Details
                        </h3>
                        
                        <div class="form-row-3">
                            <div class="form-group">
                                <label>Publication Year</label>
                                <input type="number" id="publicationYear" min="1000" max="<?php echo date('Y'); ?>" placeholder="<?php echo date('Y'); ?>">
                            </div>
                            <div class="form-group">
                                <label>Language</label>
                                <input type="text" id="language" value="English" placeholder="English">
                            </div>
                            <div class="form-group">
                                <label>Pages</label>
                                <input type="number" id="pages" min="1" placeholder="Number of pages">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Library Information -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-tag"></i>
                            Library Information
                        </h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Dewey Decimal</label>
                                <input type="text" id="deweyDecimal" placeholder="e.g., 005.133">
                            </div>
                            <div class="form-group">
                                <label>Call Number</label>
                                <input type="text" id="callNumber" placeholder="e.g., QA76.73.P98">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Course Related</label>
                                <input type="text" id="courseRelated" placeholder="e.g., BSCS, BSIT">
                                <small>Enter course code if this book is course-related</small>
                            </div>
                            <div class="form-group">
                                <label>Total Copies *</label>
                                <input type="number" id="totalCopies" min="0" value="1" required placeholder="Number of copies">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Description & Cover -->
                    <div class="form-section">
                        <h3 class="form-section-title">
                            <i class="fas fa-align-left"></i>
                            Description & Cover
                        </h3>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="description" rows="4" placeholder="Brief description of the book..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Cover Image URL</label>
                            <input type="url" id="coverImage" placeholder="https://example.com/cover.jpg" onchange="previewCover()">
                            <small>Enter a URL to the book's cover image</small>
                            <div class="cover-preview" id="coverPreview">
                                <span style="color: var(--text-muted);">No image</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" style="background: var(--border); color: var(--text-dark);" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Book
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let isEditMode = false;

        function openAddModal() {
            isEditMode = false;
            document.getElementById('modalTitle').textContent = 'Add New Book';
            document.getElementById('bookForm').reset();
            document.getElementById('bookId').value = '';
            
            // Uncheck all authors
            document.querySelectorAll('input[name="author_ids[]"]').forEach(cb => cb.checked = false);
            
            // Clear cover preview
            document.getElementById('coverPreview').innerHTML = '<span style="color: var(--text-muted);">No image</span>';
            
            document.getElementById('bookModal').classList.add('active');
        }

        function editBook(book) {
            isEditMode = true;
            document.getElementById('modalTitle').textContent = 'Edit Book';
            document.getElementById('bookId').value = book.book_id;
            document.getElementById('title').value = book.title || '';
            document.getElementById('subtitle').value = book.subtitle || '';
            document.getElementById('isbn').value = book.isbn || '';
            document.getElementById('isbn13').value = book.isbn13 || '';
            document.getElementById('edition').value = book.edition || '';
            document.getElementById('categoryId').value = book.category_id || '';
            document.getElementById('publisherId').value = book.publisher_id || '';
            document.getElementById('publicationYear').value = book.publication_year || '';
            document.getElementById('language').value = book.language || 'English';
            document.getElementById('pages').value = book.pages || '';
            document.getElementById('deweyDecimal').value = book.dewey_decimal || '';
            document.getElementById('callNumber').value = book.call_number || '';
            document.getElementById('courseRelated').value = book.course_related || '';
            document.getElementById('totalCopies').value = book.total_copies || 1;
            document.getElementById('description').value = book.description || '';
            document.getElementById('coverImage').value = book.cover_image || '';
            
            // Preview cover if available
            if (book.cover_image) {
                document.getElementById('coverPreview').innerHTML = `<img src="${book.cover_image}" alt="Cover">`;
            }
            
            // TODO: Handle author_ids array when editing (requires backend to return author IDs)
            
            document.getElementById('bookModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('bookModal').classList.remove('active');
        }

        function previewCover() {
            const url = document.getElementById('coverImage').value;
            const preview = document.getElementById('coverPreview');
            
            if (url) {
                preview.innerHTML = `<img src="${url}" alt="Cover" onerror="this.parentElement.innerHTML='<span style=\\'color: var(--text-muted);\\'>Invalid image URL</span>'">`;
            } else {
                preview.innerHTML = '<span style="color: var(--text-muted);">No image</span>';
            }
        }

        async function saveBook(event) {
            event.preventDefault();

            const bookId = document.getElementById('bookId').value;
            
            // Get selected author IDs
            const authorIds = [];
            document.querySelectorAll('input[name="author_ids[]"]:checked').forEach(cb => {
                authorIds.push(parseInt(cb.value));
            });
            
            // Collect form data
            const bookData = {
                title: document.getElementById('title').value.trim(),
                subtitle: document.getElementById('subtitle').value.trim() || null,
                isbn: document.getElementById('isbn').value.trim() || null,
                isbn13: document.getElementById('isbn13').value.trim() || null,
                edition: document.getElementById('edition').value.trim() || null,
                category_id: parseInt(document.getElementById('categoryId').value),
                publisher_id: document.getElementById('publisherId').value ? parseInt(document.getElementById('publisherId').value) : null,
                publication_year: document.getElementById('publicationYear').value ? parseInt(document.getElementById('publicationYear').value) : null,
                language: document.getElementById('language').value.trim() || 'English',
                pages: document.getElementById('pages').value ? parseInt(document.getElementById('pages').value) : null,
                dewey_decimal: document.getElementById('deweyDecimal').value.trim() || null,
                call_number: document.getElementById('callNumber').value.trim() || null,
                course_related: document.getElementById('courseRelated').value.trim() || null,
                total_copies: parseInt(document.getElementById('totalCopies').value) || 0,
                description: document.getElementById('description').value.trim() || null,
                cover_image: document.getElementById('coverImage').value.trim() || null,
                author_ids: authorIds
            };

            // Validate required fields
            if (!bookData.title) {
                alert('Please enter a book title');
                return;
            }
            
            if (!bookData.category_id) {
                alert('Please select a category');
                return;
            }
            
            if (authorIds.length === 0) {
                alert('Please select at least one author');
                return;
            }

            try {
                const url = isEditMode 
                    ? `<?php echo API_URL; ?>/api/books/${bookId}`
                    : '<?php echo API_URL; ?>/api/books';
                
                console.log('Sending book data:', bookData);
                
                const response = await fetch(url, {
                    method: isEditMode ? 'PUT' : 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    credentials: 'include',
                    body: JSON.stringify(bookData)
                });

                const result = await response.json();
                console.log('Server response:', result);

                if (response.ok) {
                    alert(result.message || 'Book saved successfully!');
                    closeModal();
                    location.reload();
                } else {
                    const errorMsg = result.error || result.message || 'Failed to save book';
                    alert('Error: ' + errorMsg);
                    console.error('Server error:', result);
                }
            } catch (error) {
                alert('Network Error: ' + error.message);
                console.error('Catch error:', error);
            }
        }

        async function deleteBook(bookId) {
            if (!confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
                return;
            }

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/books/${bookId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-Dev-Admin': '1'
                    },
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Book deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to delete book'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function filterBooks() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const categoryFilter = document.getElementById('categoryFilter').value;
            const availabilityFilter = document.getElementById('availabilityFilter').value;
            const table = document.getElementById('booksTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let row of rows) {
                const cells = row.getElementsByTagName('td');
                if (cells.length === 0) continue;

                const title = cells[1].textContent.toLowerCase();
                const isbn = cells[2].textContent.toLowerCase();
                const authors = cells[3].textContent.toLowerCase();
                const category = row.dataset.category;
                const available = parseInt(row.dataset.available);

                const matchesSearch = title.includes(searchText) || 
                                    isbn.includes(searchText) || 
                                    authors.includes(searchText);
                const matchesCategory = !categoryFilter || category == categoryFilter;
                
                let matchesAvailability = true;
                if (availabilityFilter === 'available') matchesAvailability = available > 2;
                else if (availabilityFilter === 'low') matchesAvailability = available > 0 && available <= 2;
                else if (availabilityFilter === 'out') matchesAvailability = available === 0;

                row.style.display = matchesSearch && matchesCategory && matchesAvailability ? '' : 'none';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bookModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>