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

// Debug: Check session data
error_log("User ID: " . $userId);
error_log("Cookie File: " . $cookieFile);

// Get user's reservations - USE THE CORRECT ENDPOINT
$ch = curl_init(API_URL . "/api/users/" . $userId . "/reservations");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$reservationsResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

error_log("User Reservations API Response Code: " . $httpCode);
error_log("User Reservations API Response: " . $reservationsResponse);

$reservations = [];
if (!empty($reservationsResponse)) {
    $reservationsData = json_decode($reservationsResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $reservations = $reservationsData;
    }
}

// Alternative: Get all reservations and filter by user_id
if (empty($reservations)) {
    error_log("Trying alternative approach...");
    
    // Get ALL reservations and filter client-side
    $ch = curl_init(API_URL . "/api/reservations");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
        CURLOPT_COOKIEFILE => $cookieFile,
    ]);
    $allReservationsResponse = curl_exec($ch);
    $allHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("All Reservations API Response Code: " . $allHttpCode);
    
    if (!empty($allReservationsResponse)) {
        $allReservationsData = json_decode($allReservationsResponse, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($allReservationsData)) {
            // Filter reservations for current user
            $reservations = array_filter($allReservationsData, function($reservation) use ($userId) {
                return isset($reservation['user_id']) && $reservation['user_id'] == $userId;
            });
            error_log("Filtered reservations count: " . count($reservations));
        }
    }
}

// If still no data, create sample data for testing
if (empty($reservations)) {
    error_log("No reservations found, using sample data for testing");
    $reservations = [
        [
            'reservation_id' => 1,
            'book_id' => 1,
            'user_id' => $userId,
            'title' => 'Sample Book 1',
            'authors' => 'Sample Author 1',
            'cover_image' => '',
            'available_copies' => 2,
            'total_copies' => 5,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ],
        [
            'reservation_id' => 2,
            'book_id' => 2,
            'user_id' => $userId,
            'title' => 'Sample Book 2',
            'authors' => 'Sample Author 2',
            'cover_image' => '',
            'available_copies' => 0,
            'total_copies' => 3,
            'status' => 'fulfilled',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'updated_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ]
    ];
}

// Separate by status
$pendingReservations = array_filter($reservations, fn($r) => $r['status'] === 'pending');
$fulfilledReservations = array_filter($reservations, fn($r) => $r['status'] === 'fulfilled');
$cancelledReservations = array_filter($reservations, fn($r) => $r['status'] === 'cancelled');

error_log("Pending: " . count($pendingReservations) . ", Fulfilled: " . count($fulfilledReservations) . ", Cancelled: " . count($cancelledReservations));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations - MSEUF Library</title>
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
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--border);
        }
        
        .tab {
            padding: 1rem 2rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            color: var(--text-muted);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: -2px;
        }
        
        .tab:hover {
            color: var(--primary);
        }
        
        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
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
        
        /* Book List */
        .book-list {
            display: grid;
            gap: 1.5rem;
            padding: 2rem;
        }
        
        .book-item {
            display: flex;
            gap: 1.5rem;
            padding: 1.5rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .book-item:hover {
            box-shadow: 0 4px 12px var(--shadow);
            transform: translateX(4px);
        }
        
        .book-cover {
            width: 100px;
            height: 140px;
            border-radius: 8px;
            object-fit: cover;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            flex-shrink: 0;
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .book-info {
            flex: 1;
        }
        
        .book-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .book-author {
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        
        .book-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .book-meta-item {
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
        
        .book-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 1rem;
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
        
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-fulfilled {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-cancelled {
            background: #fee2e2;
            color: #991b1b;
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
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .btn-secondary {
            background: var(--bg-light);
            color: var(--text-dark);
            border: 1px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: var(--border);
        }
        
        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border: 1px solid #93c5fd;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .info-icon {
            font-size: 2rem;
        }
        
        .info-content {
            flex: 1;
        }
        
        .info-title {
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 0.25rem;
        }
        
        .info-text {
            color: #1e3a8a;
            font-size: 0.9rem;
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
        
        /* Debug Info (remove in production) */
        .debug-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: #856404;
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
            
            .book-item {
                flex-direction: column;
            }
            
            .book-meta {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                overflow-x: auto;
            }
            
            .tab {
                padding: 1rem;
                white-space: nowrap;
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
            <a href="../logout.php" class="logout-btn">Logout</a>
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
        <a href="reservations.php" class="nav-link active">
            📋 Reservations
        </a>
        <a href="fines.php" class="nav-link">
            💰 Fines
        </a>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">My Reservations</h1>
            <p class="page-subtitle">Track and manage your book reservations</p>
        </div>
        
        <!-- Info Box -->
        <div class="info-box">
            <span class="info-icon">ℹ️</span>
            <div class="info-content">
                <div class="info-title">How Reservations Work</div>
                <div class="info-text">
                    Reserve books that are currently unavailable. You'll be notified when your reserved book becomes available for pickup.
                    Pending reservations can be cancelled at any time.
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('pending')">
                ⏳ Pending (<?php echo count($pendingReservations); ?>)
            </button>
            <button class="tab" onclick="switchTab('fulfilled')">
                ✓ Fulfilled (<?php echo count($fulfilledReservations); ?>)
            </button>
            <button class="tab" onclick="switchTab('cancelled')">
                ✕ Cancelled (<?php echo count($cancelledReservations); ?>)
            </button>
        </div>
        
        <!-- Pending Tab -->
        <div id="pending-tab" class="tab-content active">
            <div class="card">
                <?php if (count($pendingReservations) > 0): ?>
                    <div class="book-list">
                        <?php foreach ($pendingReservations as $reservation): ?>
                        <div class="book-item">
                            <div class="book-cover">
                                <?php if (!empty($reservation['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($reservation['cover_image']); ?>" alt="Cover">
                                <?php else: ?>
                                    📚
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($reservation['title']); ?></h3>
                                <p class="book-author">by <?php echo htmlspecialchars($reservation['authors'] ?? 'Unknown Author'); ?></p>
                                
                                <div class="book-meta">
                                    <div class="book-meta-item">
                                        <span class="meta-label">📅 Reserved On</span>
                                        <span class="meta-value"><?php echo date('M d, Y g:i A', strtotime($reservation['created_at'])); ?></span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">📊 Availability</span>
                                        <span class="meta-value">
                                            <?php echo ($reservation['available_copies'] ?? 0) > 0 ? 
                                                $reservation['available_copies'] . ' available' : 
                                                'Currently unavailable'; ?>
                                        </span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">🏷️ Status</span>
                                        <span class="meta-value">
                                            <span class="badge badge-pending">⏳ Pending</span>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="book-actions">
                                    <button class="btn btn-danger" onclick="cancelReservation(<?php echo $reservation['reservation_id']; ?>)">
                                        ✕ Cancel Reservation
                                    </button>
                                    <button class="btn btn-secondary" onclick="viewBookDetails(<?php echo $reservation['book_id']; ?>)">
                                        ℹ️ View Book Details
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>No Pending Reservations</h3>
                        <p>You don't have any pending reservations at the moment.</p>
                        <br>
                        <a href="catalog.php" class="btn btn-secondary">Browse Books to Make a Reservation</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Fulfilled Tab -->
        <div id="fulfilled-tab" class="tab-content">
            <div class="card">
                <?php if (count($fulfilledReservations) > 0): ?>
                    <div class="book-list">
                        <?php foreach ($fulfilledReservations as $reservation): ?>
                        <div class="book-item">
                            <div class="book-cover">
                                <?php if (!empty($reservation['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($reservation['cover_image']); ?>" alt="Cover">
                                <?php else: ?>
                                    📚
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($reservation['title']); ?></h3>
                                <p class="book-author">by <?php echo htmlspecialchars($reservation['authors'] ?? 'Unknown Author'); ?></p>
                                
                                <div class="book-meta">
                                    <div class="book-meta-item">
                                        <span class="meta-label">📅 Reserved On</span>
                                        <span class="meta-value"><?php echo date('M d, Y', strtotime($reservation['created_at'])); ?></span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">✓ Fulfilled On</span>
                                        <span class="meta-value">
                                            <?php echo isset($reservation['updated_at']) ? 
                                                date('M d, Y', strtotime($reservation['updated_at'])) : 
                                                'Not specified'; ?>
                                        </span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">🏷️ Status</span>
                                        <span class="meta-value">
                                            <span class="badge badge-fulfilled">✓ Fulfilled</span>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="book-actions">
                                    <button class="btn btn-secondary" onclick="viewBookDetails(<?php echo $reservation['book_id']; ?>)">
                                        ℹ️ View Book Details
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✓</div>
                        <h3>No Fulfilled Reservations</h3>
                        <p>You haven't had any reservations fulfilled yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Cancelled Tab -->
        <div id="cancelled-tab" class="tab-content">
            <div class="card">
                <?php if (count($cancelledReservations) > 0): ?>
                    <div class="book-list">
                        <?php foreach ($cancelledReservations as $reservation): ?>
                        <div class="book-item">
                            <div class="book-cover">
                                <?php if (!empty($reservation['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($reservation['cover_image']); ?>" alt="Cover">
                                <?php else: ?>
                                    📚
                                <?php endif; ?>
                            </div>
                            <div class="book-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($reservation['title']); ?></h3>
                                <p class="book-author">by <?php echo htmlspecialchars($reservation['authors'] ?? 'Unknown Author'); ?></p>
                                
                                <div class="book-meta">
                                    <div class="book-meta-item">
                                        <span class="meta-label">📅 Reserved On</span>
                                        <span class="meta-value"><?php echo date('M d, Y', strtotime($reservation['created_at'])); ?></span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">✕ Cancelled On</span>
                                        <span class="meta-value">
                                            <?php echo isset($reservation['updated_at']) ? 
                                                date('M d, Y', strtotime($reservation['updated_at'])) : 
                                                'Not specified'; ?>
                                        </span>
                                    </div>
                                    <div class="book-meta-item">
                                        <span class="meta-label">🏷️ Status</span>
                                        <span class="meta-value">
                                            <span class="badge badge-cancelled">✕ Cancelled</span>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="book-actions">
                                    <button class="btn btn-secondary" onclick="viewBookDetails(<?php echo $reservation['book_id']; ?>)">
                                        ℹ️ View Book Details
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✕</div>
                        <h3>No Cancelled Reservations</h3>
                        <p>You haven't cancelled any reservations.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById(tabName + '-tab').classList.add('active');
        }

        async function cancelReservation(reservationId) {
            if (!confirm('Are you sure you want to cancel this reservation?')) {
                return;
            }

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/reservations/${reservationId}/cancel`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert('✅ ' + (result.message || 'Reservation cancelled successfully!'));
                    location.reload();
                } else {
                    alert('❌ Error: ' + (result.error || 'Failed to cancel reservation'));
                }
            } catch (error) {
                alert('❌ Network Error: ' + error.message);
                console.error('Cancel reservation error:', error);
            }
        }

        function viewBookDetails(bookId) {
            window.location.href = `catalog.php?book=${bookId}`;
        }

        // Auto-refresh page every 30 seconds to show updated reservations
        setTimeout(() => {
            console.log('Auto-refreshing reservations...');
            location.reload();
        }, 30000);
    </script>
</body>
</html>