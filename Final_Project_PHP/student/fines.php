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

// Get user's fines
$ch = curl_init(API_URL . "/api/users/{$userId}/fines");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$finesResponse = curl_exec($ch);
curl_close($ch);

$fines = [];
if (!empty($finesResponse)) {
    $finesData = json_decode($finesResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $fines = $finesData;
    }
}

// Calculate totals
$totalOwed = 0;
$totalPaid = 0;
foreach ($fines as $fine) {
    $amountPaid = $fine['amount_paid'] ?? 0;
    $totalPaid += $amountPaid;
    if (in_array($fine['status'], ['unpaid', 'partial'])) {
        $totalOwed += ($fine['amount'] - $amountPaid);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Fines - MSEUF Library</title>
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
            --info: #3b82f6;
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
        
        /* Navigation */
        .nav-bar {
            background: var(--bg-white);
            padding: 0 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            display: flex;
            gap: 2rem;
        }
        
        .nav-link {
            padding: 1rem 0;
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .nav-link:hover {
            color: var(--primary);
            border-bottom-color: var(--primary-light);
        }
        
        .nav-link.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2.5rem 2rem;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }
        
        .stat-card {
            background: var(--bg-white);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            border: 1px solid var(--border);
        }
        
        .stat-card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
        }
        
        .stat-icon-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .stat-icon-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .stat-info h3 {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }
        
        .stat-info .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        /* Alert */
        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }
        
        .alert-info {
            background: #dbeafe;
            border: 1px solid #93c5fd;
            color: #1e40af;
        }
        
        .alert-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        /* Card */
        .card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            border: 1px solid var(--border);
            margin-bottom: 2rem;
        }
        
        .card-header {
            padding: 1.75rem 2rem;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(to bottom, #fafafa 0%, #ffffff 100%);
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* Fine List */
        .fine-list {
            display: grid;
            gap: 1.5rem;
            padding: 2rem;
        }
        
        .fine-item {
            padding: 1.5rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .fine-item:hover {
            box-shadow: 0 4px 12px var(--shadow);
        }
        
        .fine-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .fine-id {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 600;
        }
        
        .fine-amount {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--danger);
        }
        
        .fine-reason {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }
        
        .fine-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .fine-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .meta-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .meta-value {
            font-weight: 500;
            color: var(--text-dark);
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
            background: #e0e7ff;
            color: #3730a3;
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
        
        /* Button */
        .btn {
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }
            
            .logo {
                font-size: 1.25rem;
            }
            
            .user-name {
                display: none;
            }
            
            .nav-bar {
                overflow-x: auto;
                padding: 0 1rem;
            }
            
            .container {
                padding: 1.5rem 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .fine-meta {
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
    
    <!-- Navigation -->
    <nav class="nav-bar">
        <a href="dashboard.php" class="nav-link">
            🏠 Dashboard
        </a>
        <a href="catalog.php" class="nav-link">
            📚 Browse Books
        </a>
        <a href="my-books.php" class="nav-link">
            📖 My Books
        </a>
        <a href="reservations.php" class="nav-link">
            📋 Reservations
        </a>
        <a href="fines.php" class="nav-link active">
            💰 Fines
        </a>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">My Fines</h1>
            <p class="page-subtitle">View and track your library fines</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon stat-icon-danger">
                        <span>💰</span>
                    </div>
                    <div class="stat-info">
                        <h3>Total Owed</h3>
                        <div class="stat-value">₱<?php echo number_format($totalOwed, 2); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon stat-icon-success">
                        <span>✓</span>
                    </div>
                    <div class="stat-info">
                        <h3>Total Paid</h3>
                        <div class="stat-value">₱<?php echo number_format($totalPaid, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alert -->
        <?php if ($totalOwed > 0): ?>
        <div class="alert alert-danger">
            <span class="alert-icon">⚠️</span>
            <div>
                <strong>You have outstanding fines!</strong>
                <br>Please visit the library to pay your fines of ₱<?php echo number_format($totalOwed, 2); ?>.
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <span class="alert-icon">✓</span>
            <div>
                <strong>No outstanding fines!</strong>
                <br>You're all clear. Keep up the good work!
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Fines List -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Fine History</h2>
            </div>
            <?php if (count($fines) > 0): ?>
                <div class="fine-list">
                    <?php foreach ($fines as $fine): 
                        $amountPaid = $fine['amount_paid'] ?? 0;
                        $balance = $fine['amount'] - $amountPaid;
                    ?>
                    <div class="fine-item">
                        <div class="fine-header">
                            <span class="fine-id">Fine #<?php echo $fine['fine_id']; ?></span>
                            <span class="badge badge-<?php echo strtolower($fine['status']); ?>">
                                <?php echo ucfirst($fine['status']); ?>
                            </span>
                        </div>
                        
                        <div class="fine-reason"><?php echo htmlspecialchars($fine['fine_reason']); ?></div>
                        
                        <div class="fine-meta">
                            <div class="fine-meta-item">
                                <span class="meta-label">💰 Fine Amount</span>
                                <span class="meta-value">₱<?php echo number_format($fine['amount'], 2); ?></span>
                            </div>
                            <div class="fine-meta-item">
                                <span class="meta-label">✓ Amount Paid</span>
                                <span class="meta-value">₱<?php echo number_format($amountPaid, 2); ?></span>
                            </div>
                            <div class="fine-meta-item">
                                <span class="meta-label">📊 Balance</span>
                                <span class="meta-value" style="color: var(--danger); font-weight: 700;">
                                    ₱<?php echo number_format($balance, 2); ?>
                                </span>
                            </div>
                            <div class="fine-meta-item">
                                <span class="meta-label">📅 Created</span>
                                <span class="meta-value"><?php echo date('M d, Y', strtotime($fine['created_at'])); ?></span>
                            </div>
                        </div>
                        
                        <?php if ($balance > 0): ?>
                        <div style="margin-top: 1rem; padding: 1rem; background: #fef3c7; border-radius: 8px;">
                            <strong style="color: #92400e;">📍 To pay this fine:</strong>
                            <p style="color: #92400e; font-size: 0.9rem; margin-top: 0.5rem;">
                                Please visit the library circulation desk during operating hours with your student ID.
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">✓</div>
                    <div class="empty-state-text">No fines on record</div>
                    <p style="font-size: 0.9rem; margin-top: 0.5rem;">You haven't incurred any fines. Great job!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Info Box -->
        <div style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #93c5fd; border-radius: 12px; padding: 1.5rem; margin-top: 2rem;">
            <h3 style="color: #1e40af; margin-bottom: 1rem;">ℹ️ About Library Fines</h3>
            <ul style="color: #1e3a8a; line-height: 1.8; padding-left: 1.5rem;">
                <li>Fines are charged for overdue books at ₱5.00 per day</li>
                <li>Damaged books may incur additional charges based on condition</li>
                <li>Lost books require full replacement cost plus processing fee</li>
                <li>Payment can be made at the library circulation desk</li>
                <li>Unpaid fines may result in suspension of borrowing privileges</li>
            </ul>
        </div>
    </div>
</body>
</html>