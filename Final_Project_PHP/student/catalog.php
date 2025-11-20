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

// Get all books
$ch = curl_init(API_URL . '/api/books');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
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

// Get categories
$ch = curl_init(API_URL . '/api/categories');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Dev-Admin: 1'],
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Books - MSEUF Library</title>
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

        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            line-height: 1.2;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Search Section */
        .search-section {
            background: var(--bg-white);
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            border: 1px solid var(--border-light);
        }

        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .search-input-wrapper {
            flex: 1;
            position: relative;
        }

        .search-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.1rem;
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1.5rem 1rem 3rem;
            border: 2px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(143, 0, 0, 0.1);
        }

        .search-btn {
            padding: 1rem 2rem;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .search-btn:active {
            transform: translateY(0);
        }

        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .filter-wrapper {
            position: relative;
        }

        .filter-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1rem;
            pointer-events: none;
        }

        .filter-select {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--bg-white);
            font-family: inherit;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23718096' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }

        /* Results Info */
        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding: 1rem 0;
        }

        .results-count {
            color: var(--text-medium);
            font-weight: 500;
            font-size: 0.95rem;
        }

        .results-count strong {
            color: var(--primary);
            font-weight: 700;
        }

        /* Books Grid */
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.5rem;
        }

        .book-card {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px solid var(--border-light);
            display: flex;
            flex-direction: column;
        }

        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
        }

        .book-card-cover {
            width: 100%;
            height: 300px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            position: relative;
            overflow: hidden;
        }

        .book-card-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-cover-default {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .book-cover-default::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: repeating-linear-gradient(45deg,
                    transparent,
                    transparent 10px,
                    rgba(255, 255, 255, 0.03) 10px,
                    rgba(255, 255, 255, 0.03) 20px);
            animation: shimmer 20s linear infinite;
        }

        @keyframes shimmer {
            0% {
                transform: translate(-50%, -50%) rotate(0deg);
            }

            100% {
                transform: translate(-50%, -50%) rotate(360deg);
            }
        }

        .book-cover-default-icon {
            font-size: 3.5rem;
            margin-bottom: 0.75rem;
            z-index: 1;
            filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.3));
        }

        .book-cover-default-title {
            color: white;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.3;
            z-index: 1;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .book-cover-default-author {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.85rem;
            margin-top: 0.5rem;
            z-index: 1;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .book-cover-default-decoration {
            position: absolute;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
        }

        .book-cover-default-decoration:nth-child(1) {
            top: 1rem;
            left: 1rem;
            right: 1rem;
            bottom: 1rem;
        }

        .book-cover-default-decoration:nth-child(2) {
            top: 1.5rem;
            left: 1.5rem;
            right: 1.5rem;
            bottom: 1.5rem;
        }

        .book-card-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .badge-available {
            background: rgba(16, 185, 129, 0.95);
            color: white;
        }

        .badge-low {
            background: rgba(245, 158, 11, 0.95);
            color: white;
        }

        .badge-unavailable {
            background: rgba(239, 68, 68, 0.95);
            color: white;
        }

        .book-card-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            flex: 1;
        }

        .book-card-title {
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-dark);
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.8em;
        }

        .book-card-author {
            color: var(--text-muted);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.375rem;
        }

        .book-card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 0.75rem;
            border-top: 1px solid var(--border-light);
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .book-card-meta span {
            display: flex;
            align-items: center;
            gap: 0.375rem;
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
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow-y: auto;
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: var(--radius-xl);
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: var(--shadow-lg);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-close {
            position: sticky;
            top: 1rem;
            right: 1rem;
            float: right;
            background: var(--bg-light);
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .modal-close:hover {
            background: var(--danger);
            color: white;
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 2.5rem;
            clear: both;
        }

        .modal-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2.5rem;
            margin-top: 1rem;
        }

        .modal-cover {
            width: 100%;
            height: 400px;
            border-radius: var(--radius);
            background: linear-gradient(135deg, var(--bg-main) 0%, var(--border) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 5rem;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 1rem;
        }

        .modal-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: var(--radius);
        }

        .modal-info h2 {
            font-size: 1.875rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            line-height: 1.3;
        }

        .modal-subtitle {
            font-size: 1.125rem;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
            font-weight: 500;
        }

        .modal-author {
            color: var(--text-medium);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.05rem;
        }

        .info-grid {
            display: grid;
            gap: 1.125rem;
            margin-bottom: 2rem;
            background: var(--bg-main);
            padding: 1.5rem;
            border-radius: var(--radius);
        }

        .info-item {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 1rem;
            align-items: start;
        }

        .info-label {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .info-value {
            color: var(--text-medium);
            font-size: 0.9rem;
        }

        .info-value strong {
            color: var(--primary);
            font-weight: 700;
        }

        .modal-description {
            margin: 2rem 0;
        }

        .modal-description-title {
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }

        .modal-description-text {
            color: var(--text-medium);
            line-height: 1.8;
            font-size: 0.95rem;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            flex: 1;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-primary:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-primary:disabled {
            background: var(--border);
            color: var(--text-muted);
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: var(--bg-main);
            color: var(--text-dark);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--border);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
            grid-column: 1 / -1;
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.4;
            filter: grayscale(100%);
        }

        .empty-state-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-medium);
            margin-bottom: 0.5rem;
        }

        .empty-state-text {
            font-size: 1rem;
            color: var(--text-muted);
        }

        /* Loading State */
        .loading {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .books-grid {
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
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
            }

            .logout-btn {
                padding: 0.65rem 1rem;
                font-size: 0.85rem;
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

            .page-title {
                font-size: 1.5rem;
            }

            .search-section {
                padding: 1.5rem;
            }

            .search-bar {
                flex-direction: column;
            }

            .search-btn {
                width: 100%;
                justify-content: center;
            }

            .filters {
                grid-template-columns: 1fr;
            }

            .results-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .books-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 1rem;
            }

            .book-card-cover {
                height: 220px;
                font-size: 3rem;
            }

            .book-card-body {
                padding: 1rem;
            }

            .book-card-title {
                font-size: 0.95rem;
            }

            .book-card-author {
                font-size: 0.85rem;
            }

            .modal-body {
                padding: 1.5rem;
            }

            .modal-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .modal-cover {
                height: 300px;
                position: relative;
            }

            .modal-info h2 {
                font-size: 1.5rem;
            }

            .info-item {
                grid-template-columns: 1fr;
                gap: 0.25rem;
            }

            .modal-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 1.35rem;
            }

            .books-grid {
                grid-template-columns: 1fr;
            }

            .book-card-cover {
                height: 280px;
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
            <a href="dashboard.php" class="nav-link">
                <span>🏠</span> Dashboard
            </a>
            <a href="catalog.php" class="nav-link active">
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
            <h1 class="page-title">
                <span>📚</span> Browse Books
            </h1>
            <p class="page-subtitle">Discover and reserve books from our collection</p>
        </div>

        <!-- Search Section -->
        <section class="search-section">
            <div class="search-bar">
                <div class="search-input-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text"
                        class="search-input"
                        id="searchInput"
                        placeholder="Search for books by title, author, ISBN..."
                        onkeyup="filterBooks()"
                        autocomplete="off">
                </div>
                <button class="search-btn" onclick="filterBooks()">
                    <span>🔍</span> Search
                </button>
            </div>
            <div class="filters">
                <div class="filter-wrapper">
                    <span class="filter-icon">📂</span>
                    <select class="filter-select" id="categoryFilter" onchange="filterBooks()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-wrapper">
                    <span class="filter-icon">📊</span>
                    <select class="filter-select" id="availabilityFilter" onchange="filterBooks()">
                        <option value="">All Books</option>
                        <option value="available">Available Only</option>
                        <option value="unavailable">Unavailable</option>
                    </select>
                </div>
            </div>
        </section>

        <!-- Results Info -->
        <div class="results-info">
            <div class="results-count" id="resultsCount">
                Showing <strong><?php echo count($books); ?></strong> books
            </div>
        </div>

        <!-- Books Grid -->
        <div class="books-grid" id="booksGrid">
            <?php if (count($books) > 0): ?>
                <?php foreach ($books as $book):
                    $available = $book['available_copies'] ?? 0;
                    $status = $available == 0 ? 'unavailable' : ($available <= 2 ? 'low' : 'available');
                ?>
                    <div class="book-card"
                        data-category="<?php echo $book['category_id'] ?? ''; ?>"
                        data-available="<?php echo $available; ?>"
                        data-title="<?php echo htmlspecialchars($book['title']); ?>"
                        data-author="<?php echo htmlspecialchars($book['authors'] ?? ''); ?>"
                        data-isbn="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>"
                        onclick='showBookDetails(<?php echo json_encode($book); ?>)'>
                        <div class="book-card-cover">
                            <?php if (!empty($book['cover_image'])): ?>
                                <img src="<?php echo htmlspecialchars($book['cover_image']); ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                            <?php else: ?>
                                📚
                            <?php endif; ?>
                            <span class="book-card-badge badge-<?php echo $status; ?>">
                                <?php
                                if ($status == 'unavailable') echo '<span>❌</span> Unavailable';
                                elseif ($status == 'low') echo '<span>⚠️</span> ' . $available . ' left';
                                else echo '<span>✓</span> Available';
                                ?>
                            </span>
                        </div>
                        <div class="book-card-body">
                            <h3 class="book-card-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                            <p class="book-card-author">
                                <span>✍️</span> <?php echo htmlspecialchars($book['authors'] ?? 'Unknown Author'); ?>
                            </p>
                            <div class="book-card-meta">
                                <span>📖 <?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized'); ?></span>
                                <span>📊 <?php echo $available; ?>/<?php echo $book['total_copies']; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📚</div>
                    <div class="empty-state-title">No Books Available</div>
                    <div class="empty-state-text">There are currently no books in the library catalog.</div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Book Details Modal -->
    <div class="modal" id="bookModal" onclick="handleModalClick(event)">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()" aria-label="Close modal">&times;</button>
            <div class="modal-body" id="modalBody">
                <!-- Content will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <script>
        function showBookDetails(book) {
            const available = book.available_copies || 0;
            const canReserve = available > 0;

            const modalBody = document.getElementById('modalBody');
            modalBody.innerHTML = `
                <div class="modal-grid">
                    <div class="modal-cover">
                        ${book.cover_image ? 
                            `<img src="${escapeHtml(book.cover_image)}" alt="${escapeHtml(book.title)}">` : 
                            '📚'
                        }
                    </div>
                    <div class="modal-info">
                        <h2>${escapeHtml(book.title)}</h2>
                        ${book.subtitle ? `<p class="modal-subtitle">${escapeHtml(book.subtitle)}</p>` : ''}
                        <p class="modal-author"><span>✍️</span> by ${escapeHtml(book.authors || 'Unknown Author')}</p>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">ISBN</span>
                                <span class="info-value">${escapeHtml(book.isbn || 'N/A')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Category</span>
                                <span class="info-value">${escapeHtml(book.category_name || 'Uncategorized')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Publisher</span>
                                <span class="info-value">${escapeHtml(book.publisher_name || 'N/A')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Publication Year</span>
                                <span class="info-value">${escapeHtml(book.publication_year || 'N/A')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Language</span>
                                <span class="info-value">${escapeHtml(book.language || 'N/A')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Pages</span>
                                <span class="info-value">${escapeHtml(book.pages || 'N/A')}</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Availability</span>
                                <span class="info-value"><strong>${available} of ${book.total_copies} available</strong></span>
                            </div>
                        </div>
                        
                        ${book.description ? `
                            <div class="modal-description">
                                <div class="modal-description-title">📝 Description</div>
                                <p class="modal-description-text">${escapeHtml(book.description)}</p>
                            </div>
                        ` : ''}
                        
                        <div class="modal-actions">
                            <button class="btn btn-primary" 
                                    onclick="reserveBook(${book.book_id})" 
                                    ${!canReserve ? 'disabled' : ''}>
                                ${canReserve ? '<span>📋</span> Reserve This Book' : '<span>❌</span> Currently Unavailable'}
                            </button>
                            <button class="btn btn-secondary" onclick="closeModal()">
                                <span>✕</span> Close
                            </button>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('bookModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('bookModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        function handleModalClick(event) {
            if (event.target.id === 'bookModal') {
                closeModal();
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        async function reserveBook(bookId) {
            try {
                console.log('Attempting to reserve book:', bookId);
                console.log('User session:', <?php echo json_encode($_SESSION['user']); ?>);

                // Use form submission instead of direct API call to maintain session
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'reserve_book.php'; // Create this file

                const bookIdInput = document.createElement('input');
                bookIdInput.type = 'hidden';
                bookIdInput.name = 'book_id';
                bookIdInput.value = bookId;

                form.appendChild(bookIdInput);
                document.body.appendChild(form);
                form.submit();

            } catch (error) {
                alert('❌ Error: ' + error.message);
                console.error('Reservation error:', error);
            }
        }

        function filterBooks() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const categoryFilter = document.getElementById('categoryFilter').value;
            const availabilityFilter = document.getElementById('availabilityFilter').value;
            const cards = document.querySelectorAll('.book-card');

            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.dataset.title.toLowerCase();
                const author = card.dataset.author.toLowerCase();
                const isbn = card.dataset.isbn.toLowerCase();
                const category = card.dataset.category;
                const available = parseInt(card.dataset.available);

                const matchesSearch = title.includes(searchText) ||
                    author.includes(searchText) ||
                    isbn.includes(searchText);
                const matchesCategory = !categoryFilter || category == categoryFilter;

                let matchesAvailability = true;
                if (availabilityFilter === 'available') matchesAvailability = available > 0;
                else if (availabilityFilter === 'unavailable') matchesAvailability = available === 0;

                if (matchesSearch && matchesCategory && matchesAvailability) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Update results count
            const resultsCount = document.getElementById('resultsCount');
            resultsCount.innerHTML = `Showing <strong>${visibleCount}</strong> book${visibleCount !== 1 ? 's' : ''}`;

            // Show empty state if no results
            const grid = document.getElementById('booksGrid');
            let existingEmpty = grid.querySelector('.empty-state');

            if (visibleCount === 0 && !existingEmpty) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'empty-state';
                emptyDiv.innerHTML = `
                    <div class="empty-state-icon">🔍</div>
                    <div class="empty-state-title">No Books Found</div>
                    <div class="empty-state-text">No books match your current search and filter criteria. Try adjusting your filters.</div>
                `;
                grid.appendChild(emptyDiv);
            } else if (visibleCount > 0 && existingEmpty) {
                existingEmpty.remove();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        // Prevent body scroll when modal is open
        const modal = document.getElementById('bookModal');
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.attributeName === 'class') {
                    if (modal.classList.contains('active')) {
                        document.body.style.overflow = 'hidden';
                    } else {
                        document.body.style.overflow = '';
                    }
                }
            });
        });
        observer.observe(modal, {
            attributes: true
        });
    </script>
</body>

</html>