<?php
$adminData = [
    'username' => 'admin101',
    'email' => 'euclibrarysystem@mseuf.edu.ph',
    'password' => 'admin123',
    'first_name' => 'System',
    'last_name' => 'Administrator',
    'middle_name' => '',
    'student_id' => 'ADMIN001',
    'phone_number' => '000-000-0000',
    'address' => 'MSEUF Campus',
    'department' => 'Administration',
    'year_level' => '',
    'course' => '',
    'role_id' => 1,
    'status' => 'active'
];

$ch = curl_init('http://localhost:5000/api/users');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'x-dev-admin: 1'
    ],
    CURLOPT_POSTFIELDS => json_encode($adminData)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "<pre>";
echo "HTTP Code: $httpCode\n";
echo "Response: $response\n";

if ($httpCode === 201) {
    echo "\n✅ SUCCESS! Admin user created!\n";
    echo "Login with:\n";
    echo "Email: euclibrarysystem@mseuf.edu.ph\n";
    echo "Password: admin123\n";
} else {
    echo "\n❌ Failed to create admin user\n";
    
    // Show detailed error
    $responseData = json_decode($response, true);
    if (isset($responseData['error'])) {
        echo "Error: " . $responseData['error'] . "\n";
    }
}
echo "</pre>";

curl_close($ch);
?>