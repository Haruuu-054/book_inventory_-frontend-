<?php
session_start();
define('API_URL', 'http://localhost:5000');

// Check if user is logged in as student
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    $_SESSION['error'] = 'Please login with a valid student account';
    header("Location: catalog.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_id'])) {
    $bookId = (int)$_POST['book_id'];
    $userId = $_SESSION['user']['user_id'];
    $cookieFile = $_SESSION['cookie_file'];

    // Make reservation via API
    $ch = curl_init(API_URL . '/api/reservations');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Dev-Admin: 1'
        ],
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POSTFIELDS => json_encode([
            'book_id' => $bookId,
            'user_id' => $userId
        ])
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 201) {
        $_SESSION['success'] = 'Book reserved successfully!';
    } else {
        $result = json_decode($response, true);
        $_SESSION['error'] = $result['error'] ?? 'Failed to reserve book';
    }
    
    header("Location: catalog.php");
    exit();
}
?>