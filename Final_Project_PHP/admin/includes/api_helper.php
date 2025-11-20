<?php
/**
 * API Helper Class
 * Handles all communication with Node.js backend
 */
class ApiHelper {
    private static $apiUrl = 'http://localhost:5000';
    
    /**
     * Make API request to Node.js backend
     */
    public static function makeRequest($endpoint, $method = 'GET', $data = null) {
        $url = self::$apiUrl . $endpoint;
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json']
        ]);
        
        // Set cookie file from session
        $cookieFile = isset($_SESSION['cookie_file']) 
            ? $_SESSION['cookie_file'] 
            : sys_get_temp_dir() . '/cookie_' . session_id() . '.txt';
        
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        
        // Set method
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
        
        // Set data
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            error_log("API Request Error: " . $error);
            return [
                'success' => false,
                'error' => 'Connection error: ' . $error,
                'httpCode' => 0
            ];
        }
        
        $data = json_decode($response, true);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'data' => $data,
            'httpCode' => $httpCode,
            'error' => !($httpCode >= 200 && $httpCode < 300) ? ($data['error'] ?? 'Request failed') : null
        ];
    }
    
    /**
     * Check if user is authenticated
     */
    public static function checkAuth() {
        if (!isset($_SESSION['user'])) {
            return false;
        }
        
        // Verify with backend
        $result = self::makeRequest('/api/auth/me');
        
        if ($result['success']) {
            // Update session with fresh data
            $_SESSION['user'] = $result['data']['user'];
            return true;
        } else {
            // Session expired or invalid
            if (isset($_SESSION['cookie_file']) && file_exists($_SESSION['cookie_file'])) {
                unlink($_SESSION['cookie_file']);
            }
            unset($_SESSION['user'], $_SESSION['cookie_file']);
            return false;
        }
    }
    
    /**
     * Require authentication
     */
    public static function requireAuth() {
        if (!self::checkAuth()) {
            header("Location: /login.php");
            exit();
        }
    }
    
    /**
     * Require admin privileges
     */
    public static function requireAdmin() {
        self::requireAuth();
        
        $role = $_SESSION['user']['role'];
        if ($role !== 'admin' && $role !== 'librarian') {
            header("Location: /login.php");
            exit();
        }
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        $result = self::makeRequest('/api/auth/logout', 'POST');
        
        // Clean up cookie file
        if (isset($_SESSION['cookie_file']) && file_exists($_SESSION['cookie_file'])) {
            unlink($_SESSION['cookie_file']);
        }
        
        session_destroy();
        
        return $result['success'];
    }
    
    /**
     * Get current user
     */
    public static function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
    
    /**
     * Check if current user is admin
     */
    public static function isAdmin() {
        $user = self::getCurrentUser();
        if (!$user) return false;
        
        return $user['role'] === 'admin' || $user['role'] === 'librarian';
    }
}
?>