<?php
session_start();
require_once '../includes/User.class.php';
require_once '../includes/Book.class.php';

$user = new User();

if (!$user->isLoggedIn() || !$user->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$book = new Book();
$book_id = $_GET['id'] ?? 0;

if ($book_id) {
    $bookData = $book->getBookById($book_id);
    $authorIds = $book->getBookAuthors($book_id);
    
    if ($bookData) {
        $bookData['author_ids'] = $authorIds;
        header('Content-Type: application/json');
        echo json_encode($bookData);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Book not found']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
}
?>