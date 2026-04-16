<?php
session_start();
require_once '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'];

// Default filter - Hari ini
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-d');
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');
$filter_kendaraan = isset($_GET['filter_kendaraan']) ? $_GET['filter_kendaraan'] : '';
$filter_area = isset($_GET['filter_area']) ? $_GET['filter_area'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';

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

$where_clause = implode(" AND ", $where);

// Query utama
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

$data_laporan = mysqli_query($conn, $query);

// Hitung total
$total_transaksi = 0;
$total_pendapatan = 0;
$transaksi_selesai = 0;

$temp_data = [];
if ($data_laporan && mysqli_num_rows($data_laporan) > 0) {
    while ($row = mysqli_fetch_assoc($data_laporan)) {
        $temp_data[] = $row;
        $total_transaksi++;
        if ($row['status'] == 'selesai') {
            $total_pendapatan += $row['total_bayar'];
            $transaksi_selesai++;
        }
    }
}

// Ambil data untuk dropdown filter
$jenis_kendaraan = mysqli_query($conn, "SELECT * FROM tb_jenis_kendaraan ORDER BY nama_jenis");
$area_parkir = mysqli_query($conn, "SELECT * FROM tb_area_parkir ORDER BY kode_area");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/lprn.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
 /* ========== PERBAIKAN PRINT STYLE ========== */
@media print {
    body {
        background: white !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .navbar,
    .back-btn,
    .logout-btn,
    .filter-card,
    .btn-group,
    .page-title .btn-group,
    #tombolAksi,
    #filterCard {
        display: none !important;
    }
    
    .container {
        padding: 0 !important;
        margin: 0 !important;
        background: white !important;
    }
    
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
        background: white !important;
    }
    
    .card-header {
        background: #f5f5f5 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .card-header h3 {
        color: #333 !important;
    }
    
    th {
        background: #e0e0e0 !important;
        color: #333 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    td {
        color: #333 !important;
        border-bottom: 1px solid #ddd !important;
    }
    
    .stat-card {
        background: #f8f9fa !important;
        border: 1px solid #ddd !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .stat-value {
        color: #D4AF37 !important;
    }
    
    .status-masuk {
        background: #fff3cd !important;
        color: #856404 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .status-selesai {
        background: #d4edda !important;
        color: #155724 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .summary-footer {
        background: #f8f9fa !important;
        border: 1px solid #ddd !important;
    }
    
    .summary-value {
        color: #D4AF37 !important;
    }
    
    /* Pastikan warna emas tercetak */
    .gold-text {
        color: #D4AF37 !important;
    }

    /* Mode Khusus untuk PDF Print */
@media print {
    body.pdf-print-mode .navbar,
    body.pdf-print-mode .back-btn,
    body.pdf-print-mode .logout-btn,
    body.pdf-print-mode .filter-card,
    body.pdf-print-mode .btn-group,
    body.pdf-print-mode #tombolAksi,
    body.pdf-print-mode #filterCard {
        display: none !important;
    }
    
    body.pdf-print-mode .container {
        padding: 0 !important;
        margin: 0 !important;
    }
    
    body.pdf-print-mode .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    
    body.pdf-print-mode .stat-card {
        background: #f8f9fa !important;
        border: 1px solid #ddd !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    body.pdf-print-mode .stat-value {
        color: #D4AF37 !important;
    }
    
    body.pdf-print-mode th {
        background: #1a1a2e !important;
        color: #D4AF37 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    body.pdf-print-mode .status-masuk {
        background: #fff3cd !important;
        color: #856404 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    body.pdf-print-mode .status-selesai {
        background: #d4edda !important;
        color: #155724 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    body.pdf-print-mode .summary-footer {
        background: #f8f9fa !important;
    }
    
    body.pdf-print-mode .summary-value {
        color: #D4AF37 !important;
    }
}
}
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2>👑 SISPARKIR</h2>
            <a href="index.php" class="back-btn">
                <span>←</span> Dashboard
            </a>
        </div>
        <div class="user-info">
            <span class="user-name"><?= $nama_admin ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container" id="laporanContainer">
        <div class="page-title">
            <div>
                <h1>📊 Laporan Transaksi</h1>
                <p>Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> - <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
                <p>Tanggal Cetak: <?= date('d/m/Y H:i:s') ?></p>
            </div>
            <div class="btn-group" id="tombolAksi">
                <button onclick="exportExcel()" class="btn btn-success">
                    📥 Export Excel
                </button>
                <button onclick="cetakPDF()" class="btn btn-danger">
                    📄 Cetak PDF
                </button>
                <button onclick="cetakPrinter()" class="btn btn-warning">
                    🖨️ Cetak
                </button>
            </div>
        </div>
        
        <!-- Filter Card -->
        <div class="filter-card" id="filterCard">
            <div class="filter-title">🔍 Filter Laporan</div>
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tgl_mulai" class="filter-control" value="<?= $tgl_mulai ?>">
                </div>
                <div class="filter-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tgl_selesai" class="filter-control" value="<?= $tgl_selesai ?>">
                </div>
                <div class="filter-group">
                    <label>Jenis Kendaraan</label>
                    <select name="filter_kendaraan" class="filter-control">
                        <option value="">Semua</option>
                        <?php while($row = mysqli_fetch_assoc($jenis_kendaraan)): ?>
                        <option value="<?= $row['id_jenis_kendaraan'] ?>" <?= $filter_kendaraan == $row['id_jenis_kendaraan'] ? 'selected' : '' ?>>
                            <?= $row['nama_jenis'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Area Parkir</label>
                    <select name="filter_area" class="filter-control">
                        <option value="">Semua</option>
                        <?php 
                        mysqli_data_seek($area_parkir, 0);
                        while($row = mysqli_fetch_assoc($area_parkir)): 
                        ?>
                        <option value="<?= $row['id_area'] ?>" <?= $filter_area == $row['id_area'] ? 'selected' : '' ?>>
                            <?= $row['kode_area'] ?> - <?= $row['nama_area'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="filter_status" class="filter-control">
                        <option value="">Semua</option>
                        <option value="masuk" <?= $filter_status == 'masuk' ? 'selected' : '' ?>>Masuk</option>
                        <option value="selesai" <?= $filter_status == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <a href="laporan.php" class="btn" style="background: #6c757d; color: white;">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-icon blue">📊</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_transaksi ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💰</div>
                <div class="stat-detail">
                    <div class="stat-value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Pendapatan</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">✅</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $transaksi_selesai ?></div>
                    <div class="stat-label">Transaksi Selesai</div>
                </div>
            </div>
        </div>
        
        <!-- Tabel Detail -->
        <div class="card" id="tabelCard">
            <div class="card-header">
                <h3>📋 Detail Transaksi</h3>
                <span>Menampilkan <?= count($temp_data) ?> transaksi</span>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Parkir</th>
                            <th>Tgl Masuk</th>
                            <th>Jam Masuk</th>
                            <th>Jenis</th>
                            <th>Area</th>
                            <th>Durasi</th>
                            <th>Total Bayar</th>
                            <th>Metode</th>
                            <th>Petugas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($temp_data) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach($temp_data as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= $row['id_parkir'] ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($row['waktu_masuk'])) ?></td>
                                <td><?= date('H:i', strtotime($row['waktu_masuk'])) ?></td>
                                <td><?= $row['nama_jenis'] ?></td>
                                <td><?= $row['kode_area'] ?></td>
                                <td class="text-right"><?= $row['durasi_jam'] ? $row['durasi_jam'] . ' jam' : '-' ?></td>
                                <td class="text-right"><?= $row['total_bayar'] ? 'Rp ' . number_format($row['total_bayar'], 0, ',', '.') : '-' ?></td>
                                <td><?= $row['metode_bayar'] ? ucfirst($row['metode_bayar']) : '-' ?></td>
                                <td><?= $row['petugas_masuk'] ?></td>
                                <td>
                                    <?php if($row['status'] == 'masuk'): ?>
                                        <span class="status-badge status-masuk">Masuk</span>
                                    <?php else: ?>
                                        <span class="status-badge status-selesai">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="no-data">Tidak ada data transaksi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary -->
            <?php if (count($temp_data) > 0): ?>
            <div class="summary-footer">
                <div class="summary-item">
                    <span class="summary-label">Total Transaksi:</span>
                    <span class="summary-value"><?= $total_transaksi ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Total Pendapatan:</span>
                    <span class="summary-value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Transaksi Selesai:</span>
                    <span class="summary-value"><?= $transaksi_selesai ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Export ke Excel
        function exportExcel() {
            // Ambil elemen yang akan diexport
            let container = document.querySelector('.container');
            let cloneContainer = container.cloneNode(true);
            
            // Hapus tombol aksi dari clone
            let tombolAksi = cloneContainer.querySelector('#tombolAksi');
            if (tombolAksi) tombolAksi.remove();
            
            // Hapus filter card dari clone
            let filterCard = cloneContainer.querySelector('#filterCard');
            if (filterCard) filterCard.remove();
            
            let html = '<html><head><meta charset="UTF-8"><title>Laporan Transaksi</title>';
            html += '<style>';
            html += 'table { border-collapse: collapse; width: 100%; }';
            html += 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
            html += 'th { background-color: #1e3c72; color: white; }';
            html += '</style>';
            html += '</head><body>';
            html += cloneContainer.innerHTML;
            html += '</body></html>';
            
            let blob = new Blob([html], {type: 'application/vnd.ms-excel'});
            let link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'Laporan_Transaksi_<?= date('Ymd') ?>.xls';
            link.click();
        }
        
// Cetak PDF dengan window.print (Alternatif - lebih stabil)
function cetakPDF() {
    // Sembunyikan tombol dan filter sebelum print
    let tombolAksi = document.getElementById('tombolAksi');
    let filterCard = document.getElementById('filterCard');
    let navbar = document.querySelector('.navbar');
    
    if (tombolAksi) tombolAksi.style.display = 'none';
    if (filterCard) filterCard.style.display = 'none';
    if (navbar) navbar.style.display = 'none';
    
    // Tambahkan class khusus untuk print PDF
    document.body.classList.add('pdf-print-mode');
    
    // Print menggunakan window.print
    window.print();
    
    // Kembalikan setelah print selesai (atau dibatalkan)
    setTimeout(function() {
        if (tombolAksi) tombolAksi.style.display = 'flex';
        if (filterCard) filterCard.style.display = 'block';
        if (navbar) navbar.style.display = 'flex';
        document.body.classList.remove('pdf-print-mode');
    }, 500);
}
        
// Cetak ke printer (VERSI DIPERBAIKI - dengan tema premium)
function cetakPrinter() {
    // Sembunyikan tombol dan filter sebelum print (opsional, untuk preview)
    let tombolAksi = document.getElementById('tombolAksi');
    let filterCard = document.getElementById('filterCard');
    let navbar = document.querySelector('.navbar');
    
    // Buat konten untuk print dengan tema premium
    let printContent = `<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Transaksi Parkir</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Segoe UI', 'Montserrat', 'Poppins', Tahoma, Geneva, Verdana, sans-serif;
                background: white;
                padding: 30px;
                color: #333;
            }
            
            .print-header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 2px solid #D4AF37;
                padding-bottom: 20px;
            }
            
            .print-header h1 {
                font-size: 28px;
                color: #1a1a2e;
                margin-bottom: 8px;
            }
            
            .print-header .subtitle {
                color: #D4AF37;
                font-weight: 600;
                margin-bottom: 10px;
            }
            
            .print-header p {
                color: #666;
                font-size: 13px;
            }
            
            /* Stats Grid untuk Print */
            .stats-grid {
                display: flex;
                gap: 20px;
                margin-bottom: 30px;
                flex-wrap: wrap;
            }
            
            .stat-card {
                flex: 1;
                background: linear-gradient(145deg, #f8f9fa, #e9ecef);
                border-radius: 16px;
                padding: 20px;
                text-align: center;
                border: 1px solid #e0e0e0;
                min-width: 150px;
            }
            
            .stat-value {
                font-size: 28px;
                font-weight: 700;
                color: #D4AF37;
            }
            
            .stat-label {
                font-size: 12px;
                color: #666;
                margin-top: 5px;
            }
            
            /* Tabel */
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }
            
            th {
                background: linear-gradient(135deg, #1a1a2e, #242435);
                color: #D4AF37;
                padding: 12px 10px;
                border: 1px solid #ddd;
                font-size: 12px;
                font-weight: 600;
            }
            
            td {
                padding: 10px;
                border: 1px solid #ddd;
                font-size: 12px;
                color: #333;
            }
            
            .text-right {
                text-align: right;
            }
            
            /* Status Badge */
            .status-badge {
                display: inline-block;
                padding: 3px 10px;
                border-radius: 20px;
                font-size: 11px;
                font-weight: 600;
            }
            
            .status-masuk {
                background: #fff3cd;
                color: #856404;
            }
            
            .status-selesai {
                background: #d4edda;
                color: #155724;
            }
            
            /* Summary Footer */
            .summary-footer {
                margin-top: 25px;
                padding: 15px 20px;
                background: #f8f9fa;
                border-radius: 12px;
                display: flex;
                justify-content: flex-end;
                gap: 30px;
                flex-wrap: wrap;
                border: 1px solid #e0e0e0;
            }
            
            .summary-item {
                display: flex;
                gap: 10px;
                align-items: baseline;
            }
            
            .summary-label {
                font-size: 13px;
                font-weight: 600;
                color: #555;
            }
            
            .summary-value {
                font-size: 16px;
                font-weight: 700;
                color: #D4AF37;
            }
            
            .footer-print {
                margin-top: 30px;
                text-align: center;
                padding-top: 20px;
                border-top: 1px solid #ddd;
                font-size: 11px;
                color: #999;
            }
            
            @media print {
                body {
                    padding: 0;
                    margin: 0;
                }
                .stat-card {
                    break-inside: avoid;
                }
                table {
                    break-inside: avoid;
                }
                tr {
                    break-inside: avoid;
                }
            }
        </style>
    </head>
    <body>
        <div class="print-header">
            <h1>LAPORAN TRANSAKSI PARKIR</h1>
            <div class="subtitle">Sistem Parkir Premium</div>
            <p>Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> - <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
            <p>Tanggal Cetak: <?= date('d/m/Y H:i:s') ?></p>
            <p>Dicetak oleh: <?= $nama_admin ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $total_transaksi ?></div>
                <div class="stat-label">Total Transaksi</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $transaksi_selesai ?></div>
                <div class="stat-label">Transaksi Selesai</div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Parkir</th>
                    <th>Tgl Masuk</th>
                    <th>Jam Masuk</th>
                    <th>Jenis</th>
                    <th>Area</th>
                    <th>Durasi</th>
                    <th>Total Bayar</th>
                    <th>Metode</th>
                    <th>Petugas</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>`;
    
    <?php if (count($temp_data) > 0): ?>
        <?php $no = 1; ?>
        <?php foreach($temp_data as $row): ?>
            printContent += `<tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td><strong><?= $row['id_parkir'] ?></strong></td>
                <td><?= date('d/m/Y', strtotime($row['waktu_masuk'])) ?></td>
                <td><?= date('H:i', strtotime($row['waktu_masuk'])) ?></td>
                <td><?= $row['nama_jenis'] ?></td>
                <td><?= $row['kode_area'] ?></td>
                <td class="text-right"><?= $row['durasi_jam'] ? $row['durasi_jam'] . ' jam' : '-' ?></td>
                <td class="text-right"><?= $row['total_bayar'] ? 'Rp ' . number_format($row['total_bayar'], 0, ',', '.') : '-' ?></td>
                <td><?= $row['metode_bayar'] ? ucfirst($row['metode_bayar']) : '-' ?></td>
                <td><?= $row['petugas_masuk'] ?></td>
                <td>
                    <span class="status-badge <?= $row['status'] == 'masuk' ? 'status-masuk' : 'status-selesai' ?>">
                        <?= $row['status'] == 'masuk' ? 'Masuk' : 'Selesai' ?>
                    </span>
                </td>
            </tr>`;
        <?php endforeach; ?>
    <?php else: ?>
        printContent += `<tr><td colspan="11" style="text-align: center;">Tidak ada data transaksi</td></tr>`;
    <?php endif; ?>
    
    printContent += `
            </tbody>
        </table>
        
        <div class="summary-footer">
            <div class="summary-item">
                <span class="summary-label">Total Transaksi:</span>
                <span class="summary-value"><?= $total_transaksi ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Total Pendapatan:</span>
                <span class="summary-value">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Transaksi Selesai:</span>
                <span class="summary-value"><?= $transaksi_selesai ?></span>
            </div>
        </div>
        
        <div class="footer-print">
            <p>© <?= date('Y') ?> Sistem Parkir Premium - Laporan resmi sistem</p>
        </div>
    </body>
    </html>`;
    
    // Buka window baru untuk print
    let printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    
    printWindow.onload = function() {
        printWindow.print();
        printWindow.close();
    };
}
    </script>
</body>
</html>