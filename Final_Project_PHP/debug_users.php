<?php
echo "<h2>Debug: Checking All Users and Roles</h2>";

// Get all users from API
$ch = curl_init('http://localhost:5000/api/users');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'x-dev-admin: 1'
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "<p>HTTP Code: $httpCode</p>";

if ($httpCode === 200) {
    $users = json_decode($response, true);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>
            <th>ID</th><th>Email</th><th>Name</th><th>Role</th><th>Status</th>
          </tr>";
    
    foreach ($users as $user) {
        $bgColor = ($user['role_name'] === 'admin' || $user['role_name'] === 'librarian') ? '#e8f5e8' : '';
        echo "<tr style='background: $bgColor'>";
        echo "<td style='padding: 5px;'>{$user['user_id']}</td>";
        echo "<td style='padding: 5px;'>{$user['email']}</td>";
        echo "<td style='padding: 5px;'>{$user['first_name']} {$user['last_name']}</td>";
        echo "<td style='padding: 5px;'>{$user['role_name']}</td>";
        echo "<td style='padding: 5px;'>{$user['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Failed to fetch users</p>";
    echo "<p>Response: " . htmlspecialchars($response) . "</p>";
}

curl_close($ch);
?>