<?php
$conn = new mysqli("localhost", "root", "", "manya_portfolio");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// Helper Function: Setting Value lene ke liye
function getSetting($key, $conn) {
    $sql = "SELECT setting_value FROM site_settings WHERE setting_key='$key'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['setting_value'];
    }
    return ""; // Empty agar key na mile
}
?>