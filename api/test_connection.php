<?php
/**
 * vumpIT Database Connection Test
 * Use this to verify your database configuration
 * Access: http://your-raspberry-pi-ip/VUMPIT/api/test_connection.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>vumpIT - Database Connection Test</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
        }
        h1 {
            color: #333;
            margin-top: 0;
            border-bottom: 3px solid #00d98e;
            padding-bottom: 15px;
        }
        h2 {
            color: #555;
            margin-top: 30px;
        }
        .success {
            color: #00d98e;
            font-weight: bold;
        }
        .error {
            color: #e74c3c;
            font-weight: bold;
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        .credential {
            padding: 5px 0;
            font-family: monospace;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #667eea;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .btn {
            background: #00d98e;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #00b975;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 vumpIT Database Connection Test</h1>

<?php
// Test credentials
$host = 'localhost';
$user = 'root';
$pass = 'Vumpit';  // YOUR PASSWORD
$dbname = 'vumpit_db';
$port = '3306';

echo "<h2>📋 Testing with credentials:</h2>";
echo "<div class='info-box'>";
echo "<div class='credential'><strong>Host:</strong> $host</div>";
echo "<div class='credential'><strong>User:</strong> $user</div>";
echo "<div class='credential'><strong>Password:</strong> " . (empty($pass) ? "❌ EMPTY" : "✅ SET (hidden)") . "</div>";
echo "<div class='credential'><strong>Database:</strong> $dbname</div>";
echo "<div class='credential'><strong>Port:</strong> $port</div>";
echo "</div>";

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ];
    
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    echo "<h2 class='success'>✅ CONNECTION SUCCESSFUL!</h2>";
    
    // Test query
    $stmt = $pdo->query("SELECT DATABASE() as db, VERSION() as version, NOW() as current_time");
    $info = $stmt->fetch();
    
    echo "<div class='info-box'>";
    echo "<div class='credential'><strong>Current Database:</strong> " . $info['db'] . "</div>";
    echo "<div class='credential'><strong>MariaDB Version:</strong> " . $info['version'] . "</div>";
    echo "<div class='credential'><strong>Server Time:</strong> " . $info['current_time'] . "</div>";
    echo "</div>";
    
    // List tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_NUM);
    
    echo "<h2>📊 Tables in database ($dbname):</h2>";
    
    if (count($tables) > 0) {
        echo "<table>";
        echo "<tr><th>#</th><th>Table Name</th><th>Rows</th></tr>";
        
        $index = 1;
        foreach ($tables as $row) {
            $tableName = $row[0];
            
            // Get row count
            $countStmt = $pdo->query("SELECT COUNT(*) as count FROM `$tableName`");
            $count = $countStmt->fetch()['count'];
            
            echo "<tr>";
            echo "<td>$index</td>";
            echo "<td><strong>$tableName</strong></td>";
            echo "<td>$count rows</td>";
            echo "</tr>";
            
            $index++;
        }
        
        echo "</table>";
        
        echo "<h2>🎉 Database is properly configured!</h2>";
        echo "<p>You can now use the vumpIT application.</p>";
        echo "<a href='../index.php' class='btn'>Go to Login Page</a>";
        
    } else {
        echo "<p class='error'>⚠️ No tables found! Please run vumpit_database.sql</p>";
    }
    
    // Test a sample query
    echo "<h2>🔍 Sample Data Check:</h2>";
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $userCount = $stmt->fetch()['count'];
        echo "<div class='info-box'>";
        echo "<div class='credential'><strong>Total Users:</strong> $userCount</div>";
        
        if ($userCount > 0) {
            $stmt = $pdo->query("SELECT user_id, user_name, user_type FROM users LIMIT 5");
            echo "<h3>Sample Users:</h3>";
            echo "<table>";
            echo "<tr><th>User ID</th><th>Name</th><th>Type</th></tr>";
            while ($user = $stmt->fetch()) {
                echo "<tr>";
                echo "<td>{$user['user_id']}</td>";
                echo "<td>{$user['user_name']}</td>";
                echo "<td>{$user['user_type']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        echo "</div>";
    } catch (PDOException $e) {
        echo "<p class='error'>Could not fetch sample data: " . $e->getMessage() . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<h2 class='error'>❌ CONNECTION FAILED!</h2>";
    echo "<div class='info-box'>";
    echo "<div class='credential'><strong>Error Code:</strong> " . $e->getCode() . "</div>";
    echo "<div class='credential'><strong>Error Message:</strong> " . $e->getMessage() . "</div>";
    echo "</div>";
    
    echo "<h2>🔧 Troubleshooting Steps:</h2>";
    echo "<ol>";
    echo "<li>Verify MariaDB is running: <code>sudo systemctl status mariadb</code></li>";
    echo "<li>Check password in api/config.php (line 13)</li>";
    echo "<li>Ensure database 'vumpit_db' exists in phpMyAdmin</li>";
    echo "<li>Grant proper permissions: <code>GRANT ALL ON vumpit_db.* TO 'root'@'localhost';</code></li>";
    echo "</ol>";
}
?>

    </div>
</body>
</html>
