<?php
header('Content-Type: application/json');
require_once 'koneksi.php';

$action = $_GET['action'] ?? '';

// 1. READ, SEARCH & FILTER
if ($action === 'read') {
    $keyword = mysqli_real_escape_string($conn, $_GET['keyword'] ?? '');
    $filter  = $_GET['filter'] ?? 'semua';

    $where = "(nama_perangkat LIKE '%$keyword%' OR merek LIKE '%$keyword%' OR kategori LIKE '%$keyword%')";
    if ($filter === 'tersedia') {
        $where .= " AND stok > 3";
    } elseif ($filter === 'menipis') {
        $where .= " AND stok BETWEEN 1 AND 3";
    } elseif ($filter === 'habis') {
        $where .= " AND stok = 0";
    }

    $query = "SELECT * FROM perangkat WHERE $where ORDER BY id DESC";
    $result = mysqli_query($conn, $query);

    $items = [];
    $totalUnit = 0;
    $totalAset = 0;

    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
        $totalUnit += (int)$row['stok'];
        $totalAset += ((int)$row['harga'] * (int)$row['stok']);
    }

    echo json_encode([
        "status" => "success",
        "data" => $items,
        "stats" => [
            "total_item" => count($items),
            "total_unit" => $totalUnit,
            "total_aset" => $totalAset
        ]
    ]);
    exit;
}

// 2. CREATE & UPDATE
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = $_POST['id'] ?? '';
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_perangkat']));
    $merek    = mysqli_real_escape_string($conn, trim($_POST['merek']));
    $kategori = mysqli_real_escape_string($conn, trim($_POST['kategori']));
    $harga    = (int)$_POST['harga'];
    $stok     = (int)$_POST['stok'];

    if (empty($nama) || empty($merek)) {
        echo json_encode(["status" => "error", "message" => "Nama perangkat dan merek wajib diisi!"]);
        exit;
    }

    if ($id === '') {
        $sql = "INSERT INTO perangkat (nama_perangkat, merek, kategori, harga, stok) VALUES ('$nama', '$merek', '$kategori', $harga, $stok)";
        $msg = "Perangkat baru berhasil ditambahkan!";
    } else {
        $id = (int)$id;
        $sql = "UPDATE perangkat SET nama_perangkat='$nama', merek='$merek', kategori='$kategori', harga=$harga, stok=$stok WHERE id=$id";
        $msg = "Data perangkat berhasil diperbarui!";
    }

    if (mysqli_query($conn, $sql)) {
        echo json_encode(["status" => "success", "message" => $msg]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal menyimpan data."]);
    }
    exit;
}

// 3. DELETE
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (mysqli_query($conn, "DELETE FROM perangkat WHERE id=$id")) {
        echo json_encode(["status" => "success", "message" => "Perangkat berhasil dihapus."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal menghapus perangkat."]);
    }
    exit;
}
?>