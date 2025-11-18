<?php
require_once 'config.php';
$db = getDBConnection();

if (isset($_GET['coach_id'])) {
    $stmt = $db->prepare("SELECT * FROM coach_statistics WHERE coach_id = ?");
    $stmt->execute([$_GET['coach_id']]);
    sendJSON(['success' => true, 'statistics' => $stmt->fetch()]);
}

$stmt = $db->query("SELECT * FROM coach_statistics");
sendJSON(['success' => true, 'statistics' => $stmt->fetchAll()]);
?>