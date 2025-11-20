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

// Get fines
$ch = curl_init(API_URL . '/api/fines');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$finesResponse = curl_exec($ch);
$finesCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$fines = [];
if ($finesCode === 200 && !empty($finesResponse)) {
    $finesData = json_decode($finesResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $fines = $finesData;
    }
}

// Get users for dropdown
$ch = curl_init(API_URL . '/api/users');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$usersResponse = curl_exec($ch);
curl_close($ch);

$users = [];
if (!empty($usersResponse)) {
    $usersData = json_decode($usersResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $users = $usersData;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fines Management - MSEUF Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --secondary: #2c3e50;
            --bg-light: #f8f9fa;
            --bg-white: #ffffff;
            --text-dark: #2c3e50;
            --text-muted: #6c757d;
            --border: #e9ecef;
            --shadow: rgba(143, 0, 0, 0.08);
            --shadow-lg: rgba(143, 0, 0, 0.15);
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
            background: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.25rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            backdrop-filter: blur(10px);
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .user-name {
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .logout-btn {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.6rem 1.25rem;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
        }
        
        /* Layout */
        .container {
            display: flex;
            min-height: calc(100vh - 73px);
        }
        
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--bg-white);
            padding: 2rem 0;
            box-shadow: 2px 0 12px rgba(0, 0, 0, 0.03);
        }
        
        .sidebar-section {
            margin-bottom: 2rem;
            padding: 0 1.5rem;
        }
        
        .sidebar-title {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
            letter-spacing: 0.5px;
        }
        
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            margin-bottom: 0.25rem;
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .sidebar a:hover {
            background: rgba(143, 0, 0, 0.05);
            border-left-color: var(--primary-light);
            color: var(--primary);
        }
        
        .sidebar a.active {
            background: linear-gradient(90deg, rgba(143, 0, 0, 0.1) 0%, rgba(143, 0, 0, 0.05) 100%);
            border-left-color: var(--primary);
            color: var(--primary);
            font-weight: 600;
        }
        
        .sidebar-icon {
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2.5rem;
            overflow-y: auto;
        }
        
        .page-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px var(--shadow-lg);
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        .stat-card {
            background: var(--bg-white);
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid var(--border);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            flex-shrink: 0;
        }
        
        .stat-icon-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .stat-icon-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .stat-icon-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .stat-content {
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
            line-height: 1;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        /* Filters */
        .filters {
            background: var(--bg-white);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
        }
        
        .filter-group input,
        .filter-group select {
            padding: 0.625rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            min-width: 200px;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Card */
        .card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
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
            background: #fafafa;
        }
        
        .data-table th {
            padding: 1.25rem 2rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }
        
        .data-table td {
            padding: 1.25rem 2rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-dark);
            font-size: 0.95rem;
        }
        
        .data-table tbody tr {
            transition: all 0.2s ease;
        }
        
        .data-table tbody tr:hover {
            background: rgba(143, 0, 0, 0.02);
        }
        
        .data-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 0.375rem 0.875rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        
        .badge-unpaid {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .badge-partial {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-paid {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-waived {
            background: #dbeafe;
            color: #1e40af;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.4rem 0.75rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
            color: white;
        }
        
        .action-btn:hover {
            transform: translateY(-1px);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s ease;
        }
        
        .modal-close:hover {
            background: var(--bg-light);
            color: var(--text-dark);
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-size: 0.9rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }
        
        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .amount-display {
            font-weight: 700;
            color: var(--danger);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                padding: 1.5rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .filter-group input,
            .filter-group select {
                min-width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">📚 MSEUF Library</div>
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
    
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-section">
                <div class="sidebar-title">Main Menu</div>
                <a href="dashboard.php">
                    <span class="sidebar-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="books.php">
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
                <a href="fines.php" class="active">
                    <span class="sidebar-icon">💰</span>
                    <span>Fines</span>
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
                <h1 class="page-title">Fines Management</h1>
                <button class="btn btn-primary" onclick="openAddFineModal()">
                    ➕ Add Fine
                </button>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <?php
                $unpaidFines = array_filter($fines, fn($f) => $f['status'] === 'unpaid');
                $partialFines = array_filter($fines, fn($f) => $f['status'] === 'partial');
                $paidFines = array_filter($fines, fn($f) => $f['status'] === 'paid');
                
                $totalUnpaid = array_sum(array_map(fn($f) => $f['amount'] - ($f['amount_paid'] ?? 0), $unpaidFines));
                $totalPartial = array_sum(array_map(fn($f) => $f['amount'] - ($f['amount_paid'] ?? 0), $partialFines));
                $totalCollected = array_sum(array_map(fn($f) => $f['amount_paid'] ?? 0, $fines));
                ?>
                <div class="stat-card">
                    <div class="stat-icon stat-icon-danger">
                        <span>💰</span>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value">₱<?php echo number_format($totalUnpaid, 2); ?></div>
                        <div class="stat-label">Unpaid Fines</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-warning">
                        <span>⚠️</span>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value">₱<?php echo number_format($totalPartial, 2); ?></div>
                        <div class="stat-label">Partial Payments</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-success">
                        <span>✓</span>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value">₱<?php echo number_format($totalCollected, 2); ?></div>
                        <div class="stat-label">Total Collected</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" id="searchInput" placeholder="Search by user..." onkeyup="filterFines()">
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select id="statusFilter" onchange="filterFines()">
                        <option value="">All Status</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="partial">Partial</option>
                        <option value="paid">Paid</option>
                        <option value="waived">Waived</option>
                    </select>
                </div>
            </div>

            <!-- Fines Table -->
            <div class="card">
                <div class="table-responsive">
                    <table class="data-table" id="finesTable">
                        <thead>
                            <tr>
                                <th>Fine ID</th>
                                <th>User</th>
                                <th>Student ID</th>
                                <th>Reason</th>
                                <th>Amount</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($fines) > 0): ?>
                                <?php foreach ($fines as $fine): 
                                    $amountPaid = $fine['amount_paid'] ?? 0;
                                    $balance = $fine['amount'] - $amountPaid;
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $fine['fine_id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($fine['first_name'] . ' ' . $fine['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($fine['student_id'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($fine['fine_reason']); ?></td>
                                    <td class="amount-display">₱<?php echo number_format($fine['amount'], 2); ?></td>
                                    <td>₱<?php echo number_format($amountPaid, 2); ?></td>
                                    <td class="amount-display">₱<?php echo number_format($balance, 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($fine['status']); ?>">
                                            <?php echo ucfirst($fine['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($fine['status'] === 'unpaid' || $fine['status'] === 'partial'): ?>
                                            <div class="action-buttons">
                                                <button class="action-btn btn-success" onclick='openPaymentModal(<?php echo json_encode($fine); ?>)'>Pay</button>
                                                <button class="action-btn btn-warning" onclick="waiveFine(<?php echo $fine['fine_id']; ?>)">Waive</button>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 0.85rem;">
                                                <?php echo ucfirst($fine['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">💰</div>
                                            <div class="empty-state-text">No fines found</div>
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

    <!-- Add Fine Modal -->
    <div class="modal" id="addFineModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add Fine</h2>
                <button class="modal-close" onclick="closeAddFineModal()">&times;</button>
            </div>
            <form id="addFineForm" onsubmit="addFine(event)">
                <div class="modal-body">
                    <div class="form-group">
                        <label>User *</label>
                        <select id="fineUserId" name="user_id" required>
                            <option value="">Select User</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>">
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . ($user['student_id'] ?? $user['email']) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Amount (₱) *</label>
                        <input type="number" id="fineAmount" name="amount" step="0.01" min="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Reason *</label>
                        <textarea id="fineReason" name="fine_reason" rows="3" required placeholder="e.g., Late return, Damaged book..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeAddFineModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Fine</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal" id="paymentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Process Payment</h2>
                <button class="modal-close" onclick="closePaymentModal()">&times;</button>
            </div>
            <form id="paymentForm" onsubmit="processPayment(event)">
                <div class="modal-body">
                    <input type="hidden" id="paymentFineId">
                    
                    <div class="form-group">
                        <label>Fine Amount</label>
                        <input type="text" id="fineAmountDisplay" readonly style="background: var(--bg-light);">
                    </div>
                    
                    <div class="form-group">
                        <label>Amount Paid</label>
                        <input type="text" id="amountPaidDisplay" readonly style="background: var(--bg-light);">
                    </div>
                    
                    <div class="form-group">
                        <label>Remaining Balance</label>
                        <input type="text" id="balanceDisplay" readonly style="background: var(--bg-light); color: var(--danger); font-weight: 600;">
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Amount (₱) *</label>
                        <input type="number" id="paymentAmount" name="payment_amount" step="0.01" min="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <select id="paymentMethod" name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="card">Card</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closePaymentModal()">Cancel</button>
                    <button type="submit" class="btn btn-success">Process Payment</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddFineModal() {
            document.getElementById('addFineForm').reset();
            document.getElementById('addFineModal').classList.add('active');
        }

        function closeAddFineModal() {
            document.getElementById('addFineModal').classList.remove('active');
        }

        function openPaymentModal(fine) {
            const amountPaid = fine.amount_paid || 0;
            const balance = fine.amount - amountPaid;
            
            document.getElementById('paymentFineId').value = fine.fine_id;
            document.getElementById('fineAmountDisplay').value = '₱' + parseFloat(fine.amount).toFixed(2);
            document.getElementById('amountPaidDisplay').value = '₱' + parseFloat(amountPaid).toFixed(2);
            document.getElementById('balanceDisplay').value = '₱' + parseFloat(balance).toFixed(2);
            document.getElementById('paymentAmount').max = balance;
            document.getElementById('paymentAmount').value = balance;
            document.getElementById('paymentForm').reset();
            document.getElementById('paymentAmount').value = balance;
            document.getElementById('paymentModal').classList.add('active');
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }

        async function addFine(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData.entries());

            try {
                const response = await fetch('<?php echo API_URL; ?>/api/fines', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    body: JSON.stringify(data),
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Fine added successfully!');
                    closeAddFineModal();
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to add fine'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        async function processPayment(event) {
            event.preventDefault();
            
            const fineId = document.getElementById('paymentFineId').value;
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData.entries());

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/fines/${fineId}/pay`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    body: JSON.stringify(data),
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Payment processed successfully!');
                    closePaymentModal();
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to process payment'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        async function waiveFine(fineId) {
            const reason = prompt('Enter reason for waiving this fine:');
            if (!reason) return;

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/fines/${fineId}/waive`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    body: JSON.stringify({ waive_reason: reason }),
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Fine waived successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to waive fine'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function filterFines() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const table = document.getElementById('finesTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let row of rows) {
                const cells = row.getElementsByTagName('td');
                if (cells.length === 0) continue;

                const user = cells[1].textContent.toLowerCase();
                const status = cells[7].textContent.toLowerCase();

                const matchesSearch = user.includes(searchText);
                const matchesStatus = !statusFilter || status.includes(statusFilter);

                row.style.display = matchesSearch && matchesStatus ? '' : 'none';
            }
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const addFineModal = document.getElementById('addFineModal');
            const paymentModal = document.getElementById('paymentModal');
            
            if (event.target === addFineModal) {
                closeAddFineModal();
            } else if (event.target === paymentModal) {
                closePaymentModal();
            }
        }
    </script>
</body>
</html>