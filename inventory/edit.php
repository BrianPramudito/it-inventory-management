
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../config/database.php';


function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID barang tidak valid.');
}

$stmt = $pdo->prepare(
    "SELECT * FROM inventory_items WHERE id = :id"
);
$stmt->execute([':id' => $id]);

$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    exit('Data barang tidak ditemukan.');
}

$form = $item;
$errors = [];

$categories = [
    'Laptop',
    'Komputer',
    'Printer',
    'Monitor',
    'Aksesoris',
    'Jaringan',
    'Lainnya'
];

$conditions = ['Baik', 'Perlu Perbaikan', 'Rusak'];

$statuses = ['Tersedia', 'Digunakan', 'Tidak Aktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !is_string($sessionToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang formulir.');
    }


    foreach ($form as $key => $value) {
        if (isset($_POST[$key])) {
            $form[$key] = trim((string) $_POST[$key]);
        }
    }

    if ($form['item_code'] === '' || strlen($form['item_code']) > 30) {
        $errors[] = 'Kode barang wajib diisi dan maksimal 30 karakter.';
    }

    if ($form['item_name'] === '' || strlen($form['item_name']) > 150) {
        $errors[] = 'Nama perangkat wajib diisi dan maksimal 150 karakter.';
    }

    if (!in_array($form['category'], $categories, true)) {
        $errors[] = 'Kategori tidak valid.';
    }

    if (strlen($form['brand']) > 100 || strlen($form['location']) > 100) {
        $errors[] = 'Merek dan lokasi maksimal 100 karakter.';
    }

    $quantity = filter_var(
        $form['quantity'],
        FILTER_VALIDATE_INT
    );

    if ($quantity === false || $quantity < 1) {
        $errors[] = 'Jumlah barang minimal 1.';
    }

    if (!in_array($form['item_condition'], $conditions, true)) {
        $errors[] = 'Kondisi barang tidak valid.';
    }

    if (!in_array($form['item_status'], $statuses, true)) {
        $errors[] = 'Status barang tidak valid.';
    }

    if (!$errors) {

        try {

            $sql = "
                UPDATE inventory_items SET
                    item_code = :item_code,
                    item_name = :item_name,
                    category = :category,
                    brand = :brand,
                    quantity = :quantity,
                    item_condition = :item_condition,
                    item_status = :item_status,
                    location = :location,
                    notes = :notes
                WHERE id = :id
            ";

            $update = $pdo->prepare($sql);

            $update->execute([
                ':item_code' => $form['item_code'],
                ':item_name' => $form['item_name'],
                ':category' => $form['category'],
                ':brand' => $form['brand'],
                ':quantity' => $quantity,
                ':item_condition' => $form['item_condition'],
                ':item_status' => $form['item_status'],
                ':location' => $form['location'],
                ':notes' => $form['notes'],
                ':id' => $id
            ]);

            header('Location: ../index.php?success=updated#inventory');
            exit;

        } catch (PDOException $error) {

            error_log($error->getMessage());

            if ($error->getCode() === '23000') {
                $errors[] = 'Kode barang sudah digunakan.';
            } else {
                $errors[] = 'Data gagal diperbarui. Periksa database.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang | IT Inventory</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="form-page">

<main class="form-container">

    <div class="form-header">
        <p class="eyebrow">INVENTORY MANAGEMENT</p>
        <h1>Edit Barang</h1>
        <p>Perbarui informasi perangkat IT.</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= (int) $id ?>">


<input
    type="hidden"
    name="csrf_token"
    value="<?= e($_SESSION['csrf_token']) ?>"
>


        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="form-grid">

            <div class="form-group">
                <label>Kode Barang *</label>
                <input type="text" name="item_code" maxlength="30"
                       value="<?= e($form['item_code']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Perangkat *</label>
                <input type="text" name="item_name" maxlength="150"
                       value="<?= e($form['item_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Kategori *</label>
                <select name="category" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category) ?>"
                            <?= $form['category'] === $category ? 'selected' : '' ?>>
                            <?= e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Merek</label>
                <input type="text" name="brand" maxlength="100"
                       value="<?= e($form['brand']) ?>">
            </div>

            <div class="form-group">
                <label>Jumlah *</label>
                <input type="number" name="quantity" min="1"
                       value="<?= e($form['quantity']) ?>" required>
            </div>

            <div class="form-group">
                <label>Kondisi Barang *</label>
                <select name="item_condition" required>
                    <?php foreach ($conditions as $condition): ?>
                        <option value="<?= e($condition) ?>"
                            <?= $form['item_condition'] === $condition ? 'selected' : '' ?>>
                            <?= e($condition) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Status Barang *</label>
                <select name="item_status" required>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= e($status) ?>"
                            <?= $form['item_status'] === $status ? 'selected' : '' ?>>
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Lokasi</label>
                <input type="text" name="location" maxlength="100"
                       value="<?= e($form['location']) ?>">
            </div>

            <div class="form-group full-width">
                <label>Catatan</label>
                <textarea name="notes" rows="4"><?= e($form['notes']) ?></textarea>
            </div>

        </div>

        <div class="form-actions">
            <a href="../index.php" class="btn-secondary">Kembali</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>

    </form>

</main>

</body>
</html>
