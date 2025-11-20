<?php
session_start();
define('API_URL', 'http://localhost:5000');

if (!isset($_SESSION['user']) || !isset($_SESSION['cookie_file'])) {
    header("Location: ../login.php");
    exit();
}

$cookieFile = $_SESSION['cookie_file'];

// Get transactions
$ch = curl_init(API_URL . '/api/transactions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$transactionsResponse = curl_exec($ch);
curl_close($ch);

$transactions = [];
if (!empty($transactionsResponse)) {
    $transactions = json_decode($transactionsResponse, true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - MSEUF Library</title>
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

        .page-title-section {
            flex: 1;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
            font-weight: 400;
        }

        /* Toolbar */
        .toolbar {
            background: var(--bg-white);
            padding: 1.75rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1.25rem;
            align-items: flex-end;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 0.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            bottom: 0.875rem;
            color: var(--text-muted);
            font-size: 1rem;
        }

        .filter-group {
            display: flex;
            gap: 1rem;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            min-width: 160px;
        }

        .filter-item label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-select {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-select:focus {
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

        .badge-active {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-completed {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-overdue {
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
            border-radius: 8px;
            font-size: 0.85rem;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-weight: 600;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .action-btn-return {
            background: #d1fae5;
            color: #065f46;
        }

        .action-btn-return:hover {
            background: #a7f3d0;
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

        .page-header, .toolbar, .card {
            animation: fadeInUp 0.5s ease forwards;
        }

        .toolbar { animation-delay: 0.1s; }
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

            .toolbar {
                flex-direction: column;
                padding: 1.25rem;
            }

            .search-box {
                width: 100%;
                min-width: 100%;
            }

            .filter-group {
                width: 100%;
                flex-direction: column;
            }

            .filter-item {
                width: 100%;
                min-width: 100%;
            }

            .data-table th,
            .data-table td {
                padding: 1rem;
                font-size: 0.85rem;
            }

            .action-buttons {
                flex-direction: column;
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
                <a href="books.php">
                    <span class="sidebar-icon">📚</span>
                    <span>Books</span>
                </a>
                <a href="users.php">
                    <span class="sidebar-icon">👥</span>
                    <span>Borrowers</span>
                </a>
                <a href="transactions.php" class="active">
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
                <div class="page-title-section">
                    <h1 class="page-title">Transactions</h1>
                    <p class="page-subtitle">Manage book borrowing and returns</p>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="toolbar">
                <div class="search-box">
                    <label><i class="fas fa-search"></i> Search</label>
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchInput" placeholder="Search transactions..." onkeyup="filterTransactions()">
                </div>
                <div class="filter-group">
                    <div class="filter-item">
                        <label><i class="fas fa-filter"></i> Status</label>
                        <select class="filter-select" id="statusFilter" onchange="filterTransactions()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Transactions Table -->
            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Book</th>
                                <th>Borrow Date</th>
                                <th>Due Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="transactionsTable">
                            <?php if (count($transactions) > 0): ?>
                                <?php foreach ($transactions as $trans): 
                                    $isOverdue = $trans['status'] === 'active' && strtotime($trans['due_date']) < time();
                                    $status = $isOverdue ? 'overdue' : $trans['status'];
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $trans['transaction_id']; ?></strong></td>
                                    <td><strong><?php echo htmlspecialchars($trans['first_name'] . ' ' . $trans['last_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($trans['title']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($trans['borrowed_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($trans['due_date'])); ?></td>
                                    <td><?php echo $trans['return_date'] ? date('M d, Y', strtotime($trans['return_date'])) : '-'; ?></td>
                                    <td><span class="badge badge-<?php echo $status; ?>"><?php echo ucfirst($status); ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($trans['status'] === 'active'): ?>
                                                <button class="action-btn action-btn-return" onclick="returnBook(<?php echo $trans['transaction_id']; ?>)">
                                                    <i class="fas fa-check"></i> Return
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">📭</div>
                                            <div class="empty-state-text">No transactions found</div>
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

    <script>
        function filterTransactions() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const status = document.getElementById('statusFilter').value.toLowerCase();
            const rows = document.querySelectorAll('#transactionsTable tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const matchesSearch = text.includes(search);
                const matchesStatus = !status || text.includes(status);
                row.style.display = matchesSearch && matchesStatus ? '' : 'none';
            });
        }

        async function returnBook(transactionId) {
            if (!confirm('Mark this book as returned?')) return;

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/transactions/${transactionId}/return`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ condition_status: 'good' })
                });

                const result = await response.json();
                if (response.ok) {
                    alert(result.message);
                    location.reload();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }
    </script>
</body>
</html>