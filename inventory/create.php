
<?php

// ========================================
// 1. SESSION DAN CSRF TOKEN
// ========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ========================================
// 2. KONEKSI DATABASE
// ========================================

require_once __DIR__ . '/../config/database.php';

// ========================================
// 3. FUNGSI KEAMANAN OUTPUT
// ========================================

function e($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ========================================
// 4. DATA FORMULIR
// ========================================

$form = [
    'item_code' => '',
    'item_name' => '',
    'category' => '',
    'brand' => '',
    'quantity' => '1',
    'item_condition' => 'Baik',
    'item_status' => 'Tersedia',
    'location' => '',
    'notes' => ''
];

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

$conditions = [
    'Baik',
    'Perlu Perbaikan',
    'Rusak'
];

$statuses = [
    'Tersedia',
    'Digunakan',
    'Tidak Aktif'
];

// ========================================
// 5. PROSES FORMULIR POST
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Pemeriksaan CSRF Token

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

    // Mengambil data dari formulir

    foreach ($form as $key => $value) {

        $postedValue = $_POST[$key] ?? $value;

        $form[$key] = is_string($postedValue)
            ? trim($postedValue)
            : '';

    }

    // ========================================
    // 6. VALIDASI DATA
    // ========================================

    if ($form['item_code'] === '') {
        $errors[] = 'Kode barang wajib diisi.';
    }

    if (strlen($form['item_code']) > 30) {
        $errors[] = 'Kode barang maksimal 30 karakter.';
    }

    if ($form['item_name'] === '') {
        $errors[] = 'Nama perangkat wajib diisi.';
    }

    if (strlen($form['item_name']) > 150) {
        $errors[] = 'Nama perangkat maksimal 150 karakter.';
    }

    if (!in_array($form['category'], $categories, true)) {
        $errors[] = 'Pilih kategori perangkat yang valid.';
    }

    if (strlen($form['brand']) > 100) {
        $errors[] = 'Merek maksimal 100 karakter.';
    }

    if (strlen($form['location']) > 100) {
        $errors[] = 'Lokasi maksimal 100 karakter.';
    }

    $quantity = filter_var(
        $form['quantity'],
        FILTER_VALIDATE_INT
    );

    if ($quantity === false || $quantity < 1) {
        $errors[] = 'Jumlah barang minimal 1.';
    }

    if (!in_array($form['item_condition'], $conditions, true)) {
        $errors[] = 'Pilih kondisi barang yang valid.';
    }

    if (!in_array($form['item_status'], $statuses, true)) {
        $errors[] = 'Pilih status barang yang valid.';
    }

    // ========================================
    // 7. SIMPAN DATA KE DATABASE
    // ========================================

    if (!$errors) {

        try {

            $sql = "
                INSERT INTO inventory_items (
                    item_code,
                    item_name,
                    category,
                    brand,
                    quantity,
                    item_condition,
                    item_status,
                    location,
                    notes
                ) VALUES (
                    :item_code,
                    :item_name,
                    :category,
                    :brand,
                    :quantity,
                    :item_condition,
                    :item_status,
                    :location,
                    :notes
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':item_code' => $form['item_code'],
                ':item_name' => $form['item_name'],
                ':category' => $form['category'],
                ':brand' => $form['brand'],
                ':quantity' => $quantity,
                ':item_condition' => $form['item_condition'],
                ':item_status' => $form['item_status'],
                ':location' => $form['location'],
                ':notes' => $form['notes']
            ]);

            header('Location: ../index.php?success=added#inventory');
            exit;

        } catch (PDOException $error) {

            error_log($error->getMessage());

            if ($error->getCode() === '23000') {
                $errors[] = 'Kode barang sudah digunakan. Gunakan kode lain.';
            } else {
                $errors[] = 'Data gagal disimpan. Periksa koneksi database.';
            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Tambah Barang | IT Inventory</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="form-page">

    <main class="form-container">

        <div class="form-header">

            <p class="eyebrow">INVENTORY MANAGEMENT</p>

            <h1>Tambah Barang</h1>

            <p>Masukkan informasi perangkat IT baru.</p>

        </div>


        <?php if ($errors): ?>

            <div class="alert-error">

                <?php foreach ($errors as $error): ?>

                    <p><?= e($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <form method="POST" action="create.php">

            <!-- CSRF TOKEN -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">


                <div class="form-group">

                    <label for="item_code">Kode Barang *</label>

                    <input
                        type="text"
                        id="item_code"
                        name="item_code"
                        maxlength="30"
                        placeholder="Contoh: IT-006"
                        value="<?= e($form['item_code']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="item_name">Nama Perangkat *</label>

                    <input
                        type="text"
                        id="item_name"
                        name="item_name"
                        maxlength="150"
                        placeholder="Contoh: Laptop ASUS"
                        value="<?= e($form['item_name']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="category">Kategori *</label>

                    <select
                        id="category"
                        name="category"
                        required
                    >

                        <option value="">Pilih kategori</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e($category) ?>"
                                <?= $form['category'] === $category ? 'selected' : '' ?>
                            >
                                <?= e($category) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="brand">Merek</label>

                    <input
                        type="text"
                        id="brand"
                        name="brand"
                        maxlength="100"
                        placeholder="Contoh: ASUS"
                        value="<?= e($form['brand']) ?>"
                    >

                </div>


                <div class="form-group">

                    <label for="quantity">Jumlah *</label>

                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        min="1"
                        value="<?= e($form['quantity']) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="item_condition">Kondisi Barang *</label>

                    <select
                        id="item_condition"
                        name="item_condition"
                        required
                    >

                        <?php foreach ($conditions as $condition): ?>

                            <option
                                value="<?= e($condition) ?>"
                                <?= $form['item_condition'] === $condition ? 'selected' : '' ?>
                            >
                                <?= e($condition) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="item_status">Status Barang *</label>

                    <select
                        id="item_status"
                        name="item_status"
                        required
                    >

                        <?php foreach ($statuses as $status): ?>

                            <option
                                value="<?= e($status) ?>"
                                <?= $form['item_status'] === $status ? 'selected' : '' ?>
                            >
                                <?= e($status) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="location">Lokasi Penyimpanan</label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        maxlength="100"
                        placeholder="Contoh: Ruang IT"
                        value="<?= e($form['location']) ?>"
                    >

                </div>


                <div class="form-group full-width">

                    <label for="notes">Catatan</label>

                    <textarea
                        id="notes"
                        name="notes"
                        rows="4"
                        placeholder="Tambahkan catatan perangkat..."
                    ><?= e($form['notes']) ?></textarea>

                </div>


            </div>


            <div class="form-actions">

                <a href="../index.php" class="btn-secondary">
                    Kembali
                </a>

                <button type="submit" class="btn-primary">
                    Simpan Barang
                </button>

            </div>

        </form>

    </main>

</body>
</html>
