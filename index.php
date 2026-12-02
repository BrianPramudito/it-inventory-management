

<?php

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config/database.php';


// Fungsi untuk mengamankan output HTML
function e($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

try {

    // Mengambil ringkasan inventaris
    $summaryQuery = "
        SELECT
            COUNT(*) AS total_types,
            COALESCE(SUM(quantity), 0) AS total_units,

            COALESCE(SUM(
                CASE
                    WHEN item_status = 'Tersedia'
                    THEN quantity ELSE 0
                END
            ), 0) AS available_units,

            COALESCE(SUM(
                CASE
                    WHEN item_condition IN ('Perlu Perbaikan', 'Rusak')
                    THEN quantity ELSE 0
                END
            ), 0) AS attention_units

        FROM inventory_items
    ";

    $summary = $pdo->query($summaryQuery)->fetch();

    // Mengambil seluruh data inventaris
    $items = $pdo->query("
        SELECT *
        FROM inventory_items
        ORDER BY id DESC
    ")->fetchAll();

    // Mengambil kategori unik
    $categories = array_unique(
        array_column($items, 'category')
    );

    sort($categories);

} catch (PDOException $error) {

    error_log($error->getMessage());

    http_response_code(500);
    exit('Terjadi kesalahan saat mengambil data inventaris.');

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>IT Inventory Management System</title>

    <link rel="stylesheet"
          href="assets/css/style.css">

</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <span class="brand-icon">IT</span>
            <span>Inventory<span class="brand-light">System</span></span>
        </div>

        <p class="sidebar-label">MENU UTAMA</p>

        <nav class="sidebar-nav">

            <a href="#dashboard" class="nav-link active">
                <span>▦</span>
                Dashboard
            </a>

            <a href="#inventory" class="nav-link">
                <span>▤</span>
                Data Inventaris
            </a>

        </nav>

        <div class="sidebar-footer">
            <strong>IT Inventory</strong>
            <p>Management System</p>
            <small>Local Development</small>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">


<?php

$successMessages = [
    'added'   => 'Data inventaris berhasil ditambahkan.',
    'updated' => 'Data inventaris berhasil diperbarui.',
    'deleted' => 'Data inventaris berhasil dihapus.'
];

$successKey = $_GET['success'] ?? '';
$errorKey = $_GET['error'] ?? '';

if (is_string($successKey) && isset($successMessages[$successKey])):

?>
    <div class="alert-success">
        <?= e($successMessages[$successKey]) ?>
    </div>

<?php elseif ($errorKey === 'not_found'): ?>

    <div class="alert-error">
        Data tidak ditemukan atau sudah dihapus.
    </div>

<?php endif; ?>


<?php if (($_GET['success'] ?? '') === 'deleted'): ?>

    <div class="alert-success">
        Data inventaris berhasil dihapus.
    </div>

<?php elseif (($_GET['error'] ?? '') === 'not_found'): ?>

    <div class="alert-error">
        Data tidak ditemukan atau sudah dihapus.
    </div>

<?php endif; ?>

        <!-- HEADER -->
        <header class="topbar">

            <div>
                <p class="eyebrow">INVENTORY MANAGEMENT</p>
                <h1>Dashboard</h1>
                <p class="page-description">
                    Ringkasan pengelolaan perangkat IT.
                </p>
            </div>

            <div class="user-chip">
                <div class="avatar">IT</div>
                <div>
                    <strong>Administrator</strong>
                    <small>Inventory Manager</small>
                </div>
            </div>

        </header>


        <!-- WELCOME -->
        <section class="welcome-panel">

            <div>
                <p class="welcome-label">SELAMAT DATANG</p>

                <h2>Kelola Inventaris IT dengan Mudah</h2>

                <p>
                    Pantau dan kelola seluruh perangkat
                    IT dalam satu dashboard.
                </p>
            </div>

            <div class="welcome-icon">💻</div>

        </section>


        <!-- DASHBOARD SUMMARY -->
        <section id="dashboard" class="summary-grid">

            <article class="summary-card blue">

                <div class="card-icon">▤</div>

                <p>Jenis Perangkat</p>

                <h2>
                    <?= e($summary['total_types']) ?>
                </h2>

                <small>Total jenis barang</small>

            </article>


            <article class="summary-card purple">

                <div class="card-icon">📦</div>

                <p>Total Unit</p>

                <h2>
                    <?= e($summary['total_units']) ?>
                </h2>

                <small>Jumlah seluruh perangkat</small>

            </article>


            <article class="summary-card green">

                <div class="card-icon">✓</div>

                <p>Unit Tersedia</p>

                <h2>
                    <?= e($summary['available_units']) ?>
                </h2>

                <small>Perangkat siap digunakan</small>

            </article>


            <article class="summary-card orange">

                <div class="card-icon">!</div>

                <p>Perlu Perhatian</p>

                <h2>
                    <?= e($summary['attention_units']) ?>
                </h2>

                <small>Perangkat perlu perbaikan atau rusak</small>

            </article>

        </section>


        <!-- INVENTORY TABLE -->
        <section id="inventory" class="inventory-section">

           
<div class="section-heading">

    <div>
        <h2>Data Inventaris</h2>
        <p>
            Daftar seluruh perangkat IT yang terdaftar.
        </p>
    </div>

    <div class="section-actions">

        <span class="total-label">
            <?= e(count($items)) ?> Jenis Barang
        </span>

        <a href="inventory/create.php" class="btn-primary">
            + Tambah Barang
        </a>

    </div>

</div>


            <!-- SEARCH AND FILTER -->
            <div class="toolbar">

                <div class="search-box">

                    <span>⌕</span>

                    <input
                        type="search"
                        id="searchInput"
                        placeholder="Cari kode atau nama perangkat..."
                    >

                </div>


                <select id="categoryFilter">

                    <option value="">Semua Kategori</option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= e($category) ?>">
                            <?= e($category) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <!-- TABLE -->
            <div class="table-wrapper">

                <table id="inventoryTable">

                    <thead>

                        <tr>
                            <th>KODE</th>
                            <th>NAMA PERANGKAT</th>
                            <th>KATEGORI</th>
                            <th>MEREK</th>
                            <th>JUMLAH</th>
                            <th>KONDISI</th>
                            <th>STATUS</th>
                            <th>LOKASI</th>
                             <th>AKSI</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (count($items) > 0): ?>

                            <?php foreach ($items as $item): ?>

                                <?php

                                $conditionClass = 'badge-good';

                                if ($item['item_condition'] === 'Rusak') {
                                    $conditionClass = 'badge-broken';
                                } elseif (
                                    $item['item_condition'] === 'Perlu Perbaikan'
                                ) {
                                    $conditionClass = 'badge-warning';
                                }

                                $statusClass = 'badge-neutral';

                                if ($item['item_status'] === 'Tersedia') {
                                    $statusClass = 'badge-available';
                                } elseif (
                                    $item['item_status'] === 'Digunakan'
                                ) {
                                    $statusClass = 'badge-used';
                                }

                                ?>

                                <tr>

                                    <td class="code-cell">
                                        <?= e($item['item_code']) ?>
                                    </td>

                                    <td class="name-cell">
                                        <?= e($item['item_name']) ?>
                                    </td>

                                    <td data-category="<?= e($item['category']) ?>">
                                        <?= e($item['category']) ?>
                                    </td>

                                    <td>
                                        <?= e($item['brand']) ?>
                                    </td>

                                    <td>
                                        <?= e($item['quantity']) ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= $conditionClass ?>">
                                            <?= e($item['item_condition']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?= $statusClass ?>">
                                            <?= e($item['item_status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e($item['location']) ?>
                                    </td>

<td>
   
<td>
    <div class="action-buttons">

        <a
            href="inventory/edit.php?id=<?= (int) $item['id'] ?>"
            class="btn-edit">
            Edit
        </a>

        <form
            method="POST"
            action="inventory/delete.php"
            class="inline-delete-form"
            onsubmit="return confirm('Apakah kamu yakin ingin menghapus barang ini?');">

            <input
                type="hidden"
                name="id"
                value="<?= (int) $item['id'] ?>">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>">

            <button type="submit" class="btn-delete">
                Hapus
            </button>

        </form>

    </div>
</td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="empty-state">
                                    Belum ada data inventaris.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

                <p id="noResults" class="empty-state" hidden>
                    Data inventaris tidak ditemukan.
                </p>

            </div>

        </section>


        <!-- FOOTER -->
        <footer class="footer">

            <p>
                © 2026 IT Inventory Management System.
                All Rights Reserved.
            </p>

        </footer>

    </main>

</div>


<script src="assets/js/script.js"></script>

</body>
</html>
