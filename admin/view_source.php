<!DOCTYPE html>
<html>

<head>
    <title>Dashboard Source View</title>
    <style>
        body {
            font-family: monospace;
            background: #000;
            color: #0f0;
            padding: 20px;
        }

        pre {
            white-space: pre-wrap;
            word-wrap: break-word;
        }
    </style>
</head>

<body>
    <h1>Dashboard Page Source</h1>
    <pre><?php
    $source = file_get_contents('http://localhost/hr1/admin/dashboard.php');
    echo htmlspecialchars($source);
    ?></pre>
</body>

</html>