<?php
// Mock Request
$_GET['tab'] = 'completed';
$_SERVER['HTTP_HOST'] = 'localhost';

// Define DB credentials if config doesn't pick them up from CLI context well,
// but usually config.php works if we mock HTTP_HOST.

require 'orientation_tracking_ajax.php';

echo "--- DEBUG OUTPUT ---\n";
echo "Requested Tab: " . $_GET['tab'] . "\n";
echo "Response JSON:\n";
echo $json . "\n";

$data = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "JSON Decode Error: " . json_last_error_msg() . "\n";
} else {
    echo "Rows returned: " . count($data['data'] ?? []) . "\n";
    if (!empty($data['data'])) {
        echo "Sample Row Status: " . ($data['data'][0]['training_status'] ?? 'N/A') . "\n";
    }
}
?>