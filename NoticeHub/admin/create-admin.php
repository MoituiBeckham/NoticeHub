<?php
// create-admin.php - Run this once to create an admin user
$host = 'localhost';
$dbname = 'noticehub';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $admin_data = [
        'name' => 'System Administrator',
        'email' => 'admin@noticehub.com',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'role' => 'admin'
    ];

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$admin_data['name'], $admin_data['email'], $admin_data['password'], $admin_data['role']]);

    echo "Admin user created successfully!";
    echo "<br>Email: admin@noticehub.com";
    echo "<br>Password: admin123";
    echo "<br><strong>Remember to change the password after first login!</strong>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>