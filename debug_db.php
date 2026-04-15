<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// This script helps you verify your LIVE database settings
require_once 'config.php';

echo "<h2>Live Database Test</h2>";

// Use Reflection to get private properties from the Database class
try {
    $db_obj = new Database();
    $reflect = new ReflectionClass($db_obj);

    $props = ['host', 'db', 'user', 'pass'];
    echo "<table border='1' cellpadding='10'><tr><th>Setting</th><th>Current Value in config.php</th></tr>";

    foreach ($props as $p) {
        $prop = $reflect->getProperty($p);
        $prop->setAccessible(true);
        $val = $prop->getValue($db_obj);

        // Obfuscate password for display
        $displayVal = ($p == 'pass') ? str_repeat('*', strlen($val)) : $val;

        echo "<tr><td>$p</td><td>$displayVal</td></tr>";
    }
    echo "</table>";

    echo "<h3>Attempting Connection...</h3>";
    $conn = $db_obj->open();
    echo "<p style='color:green; font-weight:bold;'>✅ SUCCESS! The database is connected.</p>";
    echo "<p>Now you can run <a href='db_import_tool.php'>db_import_tool.php</a> to upload your data.</p>";

} catch (Exception $e) {
    echo "<p style='color:red; font-weight:bold;'>❌ CONNECTION FAILED!</p>";
    echo "<p><b>Error:</b> " . $e->getMessage() . "</p>";

    echo "<hr>";
    echo "<h4>How to fix this:</h4>";
    echo "<ol>
            <li>Go to your <b>cPanel</b>.</li>
            <li>Click <b>MySQL® Databases</b>.</li>
            <li>Look at the list of databases. It usually looks like <b>lumino_recruitment</b> (not just recruitment).</li>
            <li>Look at the list of users. It usually looks like <b>lumino_rave</b> (not just rave).</li>
            <li>Make sure you have <b>'Add User To Database'</b> and clicked 'Add' with 'All Privileges'.</li>
            <li>Update these exact names in your <b>config.php</b>.</li>
          </ol>";
}
?>