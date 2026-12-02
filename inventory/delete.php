
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Hanya izinkan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// Periksa token keamanan
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan kembali ke dashboard.');
}

// Periksa ID barang
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID barang tidak valid.');
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM inventory_items WHERE id = :id"
    );

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        header('Location: ../index.php?error=not_found#inventory');
        exit;
    }

    header('Location: ../index.php?success=deleted#inventory');
    exit;

} catch (PDOException $error) {

    error_log($error->getMessage());

    http_response_code(500);
    exit('Data gagal dihapus. Silakan periksa database.');

}
