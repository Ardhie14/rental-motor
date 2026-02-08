<?php
require_once '../config/session.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

if (!$id || !in_array($action, ['lunas'])) {
    $_SESSION['error'] = "Invalid request!";
    header("Location: index.php");
    exit();
}

// Get denda data
$query = "SELECT * FROM denda WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();
$denda = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$denda) {
    $_SESSION['error'] = "Data denda tidak ditemukan!";
    header("Location: index.php");
    exit();
}

if ($action == 'lunas') {
    if ($denda['status'] == 'lunas') {
        $_SESSION['error'] = "Denda sudah lunas!";
        header("Location: index.php");
        exit();
    }
    
    // Update denda status
    $update_query = "UPDATE denda SET status = 'lunas' WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':id', $id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success'] = "Denda berhasil ditandai sebagai lunas!";
    } else {
        $_SESSION['error'] = "Gagal memperbarui status denda!";
    }
}

header("Location: index.php");
exit();
?>