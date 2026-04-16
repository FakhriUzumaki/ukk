<?php
session_start();
require_once '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Ambil parameter filter
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-d');
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');
$filter_kendaraan = isset($_GET['filter_kendaraan']) ? $_GET['filter_kendaraan'] : '';
$filter_area = isset($_GET['filter_area']) ? $_GET['filter_area'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';
$filter_metode = isset($_GET['filter_metode']) ? $_GET['filter_metode'] : '';

// Query untuk mengambil data laporan
$where = ["DATE(t.waktu_masuk) BETWEEN '$tgl_mulai' AND '$tgl_selesai'"];

if (!empty($filter_kendaraan)) {
    $where[] = "t.id_jenis_kendaraan = '$filter_kendaraan'";
}
if (!empty($filter_area)) {
    $where[] = "t.id_area = '$filter_area'";
}
if (!empty($filter_status)) {
    $where[] = "t.status = '$filter_status'";
}
if (!empty($filter_metode)) {
    $where[] = "t.metode_bayar = '$filter_metode'";
}

$where_clause = implode(" AND ", $where);

$query = "SELECT t.*, 
                 jk.nama_jenis, 
                 ap.kode_area, ap.nama_area,
                 u_masuk.nama_lengkap as petugas_masuk,
                 u_keluar.nama_lengkap as petugas_keluar
          FROM tb_transaksi t
          JOIN tb_jenis_kendaraan jk ON t.id_jenis_kendaraan = jk.id_jenis_kendaraan
          JOIN tb_area_parkir ap ON t.id_area = ap.id_area
          LEFT JOIN users u_masuk ON t.id_user_masuk = u_masuk.id_user
          LEFT JOIN users u_keluar ON t.id_user_keluar = u_keluar.id_user
          WHERE $where_clause
          ORDER BY t.waktu_masuk DESC";

$result = mysqli_query($conn, $query);

// Set header untuk download file Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Transaksi_" . date('Ymd_His') . ".xls");

// Buat tabel untuk export
?>
<html>
<head>
    <title>Laporan Transaksi</title>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th {
            background-color: #1e3c72;
            color: white;
            font-weight: bold;
            padding: 8px;
            border: 1px solid #000;
            text-align: center;
        }
        td {
            padding: 6px;
            border: 1px solid #000;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .header-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            text-align: center;
        }
        .header-periode {
            margin-bottom: 15px;
            text-align: center;
        }
        .header-info {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header-title">LAPORAN TRANSAKSI PARKIR</div>
    <div class="header-periode">Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> - <?= date('d/m/Y', strtotime($tgl_selesai)) ?></div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>ID Parkir</th>
                <th>Tanggal Masuk</th>
                <th>Jam Masuk</th>
                <th>Tanggal Keluar</th>
                <th>Jam Keluar</th>
                <th>Jenis Kendaraan</th>
                <th>Area</th>
                <th>Ciri-ciri</th>
                <th>Durasi (Jam)</th>
                <th>Total Bayar</th>
                <th>Metode Bayar</th>
                <th>Petugas Masuk</th>
                <th>Petugas Keluar</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php $no = 1; ?>
                <?php 
                $total_pendapatan = 0;
                $total_transaksi = 0;
                while($row = mysqli_fetch_assoc($result)): 
                    $total_pendapatan += $row['total_bayar'];
                    $total_transaksi++;
                ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= $row['id_parkir'] ?></td>
                    <td><?= date('d/m/Y', strtotime($row['waktu_masuk'])) ?></td>
                    <td class="text-center"><?= date('H:i:s', strtotime($row['waktu_masuk'])) ?></td>
                    <td><?= $row['waktu_keluar'] ? date('d/m/Y', strtotime($row['waktu_keluar'])) : '-' ?></td>
                    <td class="text-center"><?= $row['waktu_keluar'] ? date('H:i:s', strtotime($row['waktu_keluar'])) : '-' ?></td>
                    <td><?= $row['nama_jenis'] ?></td>
                    <td><?= $row['kode_area'] ?> - <?= $row['nama_area'] ?></td>
                    <td><?= $row['ciri_ciri'] ?></td>
                    <td class="text-center"><?= $row['durasi_jam'] ?: '-' ?></td>
                    <td class="text-right"><?= $row['total_bayar'] ? number_format($row['total_bayar'], 0, ',', '.') : '-' ?></td>
                    <td class="text-center"><?= strtoupper($row['metode_bayar'] ?: '-') ?></td>
                    <td><?= $row['petugas_masuk'] ?></td>
                    <td><?= $row['petugas_keluar'] ?: '-' ?></td>
                    <td class="text-center"><?= strtoupper($row['status']) ?></td>
                </tr>
                <?php endwhile; ?>
                <!-- Baris Total -->
                <tr style="font-weight: bold; background-color: #f0f2f5;">
                    <td colspan="10" class="text-right">TOTAL</td>
                    <td class="text-right">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></td>
                    <td colspan="4"></td>
                </tr>
                <tr>
                    <td colspan="15" class="text-center">
                        Total Transaksi: <?= $total_transaksi ?> | Total Pendapatan: Rp <?= number_format($total_pendapatan, 0, ',', '.') ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="15" style="text-align: center;">Tidak ada data transaksi</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 20px; text-align: right;">
        <p>Dicetak pada: <?= date('d/m/Y H:i:s') ?></p>
        <p>Dicetak oleh: <?= $_SESSION['nama'] ?></p>
    </div>
</body>
</html>
<?php
mysqli_close($conn);
?>