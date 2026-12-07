<?php
// Fungsi untuk mengamankan tampilan (mencegah XSS)
function e($value)
{
    if ($value === null) {
        $value = '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$filters = $data['filters'];
$items = $data['items'];
$stats = $data['stats'];
$editData = $data['editData'];
$kondisiList = $data['kondisiList'];
$flash = $data['flash'];
$old = $data['old'];
$errors = $data['errors'];

$isEdit = false;
if (!empty($editData)) {
    $isEdit = true;
}

// Menyiapkan data form (jika edit atau ada old input)
$formData = array(
    'id' => '',
    'kode_barang' => '',
    'nama_barang' => '',
    'kategori' => '',
    'jumlah' => '',
    'kondisi' => '',
    'tanggal_masuk' => '',
    'keterangan' => '',
);
if ($isEdit) {
    foreach ($formData as $key => $val) {
        if (isset($editData[$key])) {
            $formData[$key] = $editData[$key];
        }
    }
}
if (!empty($old)) {
    foreach ($formData as $key => $val) {
        if (isset($old[$key])) {
            $formData[$key] = $old[$key];
        }
    }
}

// Membuat query string filter (untuk dipertahankan saat submit/edit)
$filterParams = array();
foreach ($filters as $k => $v) {
    if ($v != '') {
        $filterParams[$k] = $v;
    }
}
$filterQuery = http_build_query($filterParams);
$formAction = 'index.php';
if ($filterQuery != '') {
    $formAction .= '?' . $filterQuery;
}
$resetUrl = 'index.php';
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris Kelas</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #f4f6f8; color: #1f2937; line-height: 1.5; }
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        h1 { margin: 0 0 16px; font-size: 26px; }
        h2 { margin: 0 0 12px; font-size: 18px; }
        .panel { background: #ffffff; border: 1px solid #d9dee3; border-radius: 6px; padding: 16px; margin-bottom: 16px; }
        .stats-grid { overflow: hidden; margin-bottom: 16px; }
        .stat-card { float: left; width: 24%; margin-right: 1.33%; background: #ffffff; border: 1px solid #d9dee3; border-left: 4px solid #2563eb; border-radius: 6px; padding: 12px; }
        .stat-card.last { margin-right: 0; }
        .stat-card.total { border-left-color: #0284c7; }
        .stat-card.baik { border-left-color: #16a34a; }
        .stat-card.rusak { border-left-color: #dc2626; }
        .stat-label { font-size: 13px; color: #6b7280; margin-bottom: 4px; }
        .stat-value { font-size: 22px; font-weight: bold; }
        .alert { padding: 12px 14px; border-radius: 6px; margin-bottom: 16px; border: 1px solid transparent; }
        .alert-success { background: #dcfce7; color: #166534; border-color: #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .alert ul { margin: 8px 0 0 18px; padding: 0; }
        .form-row { margin-bottom: 10px; }
        .form-col { display: inline-block; width: 48%; vertical-align: top; margin-right: 3%; }
        .form-col.right { margin-right: 0; }
        .form-col.full { width: 100%; margin-right: 0; }
        label { display: block; font-weight: bold; margin-bottom: 4px; font-size: 14px; }
        input[type="text"], input[type="number"], input[type="date"], select, textarea {
            width: 100%; padding: 8px 10px; border: 1px solid #bfc7d1; border-radius: 4px; font-size: 14px;
        }
        textarea { min-height: 70px; resize: vertical; }
        .radio-group label { display: inline-block; font-weight: normal; margin-right: 16px; }
        .radio-group input { margin-right: 4px; }
        .actions { margin-top: 12px; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 4px; border: 1px solid #999; cursor: pointer; font-size: 14px; text-decoration: none; color: #fff; background: #6b7280; }
        .btn-primary { background: #2563eb; border-color: #2563eb; }
        .btn-secondary { background: #e5e7eb; color: #111827; border-color: #d1d5db; }
        .btn-warning { background: #f59e0b; color: #111827; border-color: #f59e0b; }
        .btn-danger { background: #dc2626; border-color: #dc2626; }
        .btn-sm { padding: 5px 10px; font-size: 13px; }
        .filter-grid { overflow: hidden; }
        .filter-item { float: left; width: 19%; margin-right: 1.25%; margin-bottom: 10px; }
        .filter-item.last { margin-right: 0; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border: 1px solid #d9dee3; padding: 8px 10px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; }
        tr:nth-child(even) { background: #fafafa; }
        .col-aksi { white-space: nowrap; }
        .inline-form { display: inline; }
        .muted { color: #6b7280; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-baik { background: #dcfce7; color: #166534; }
        .badge-rusak { background: #fee2e2; color: #991b1b; }
        @media (max-width: 800px) {
            .stat-card { width: 48.5%; margin-right: 3%; margin-bottom: 10px; }
            .stat-card:nth-child(2) { margin-right: 0; }
            .stat-card.last { margin-right: 0; }
            .form-col { width: 100%; margin-right: 0; }
            .filter-item { width: 48.5%; margin-right: 3%; }
            .filter-item:nth-child(2n) { margin-right: 0; }
        }
        @media (max-width: 480px) {
            .stat-card, .filter-item { width: 100%; margin-right: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Sistem Inventaris Kelas</h1>

    <?php if (!empty($flash)) { ?>
        <div class="alert <?php if ($flash['type'] == 'success') { echo 'alert-success'; } else { echo 'alert-error'; } ?>">
            <?php echo e($flash['message']); ?>
            <?php if (!empty($errors)) { ?>
                <ul>
                    <?php foreach ($errors as $err) { ?>
                        <li><?php echo e($err); ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Jumlah Jenis Barang</div>
            <div class="stat-value"><?php echo e($stats['jumlah_jenis']); ?></div>
        </div>
        <div class="stat-card total">
            <div class="stat-label">Total Unit</div>
            <div class="stat-value"><?php echo e($stats['total_unit']); ?></div>
        </div>
        <div class="stat-card baik">
            <div class="stat-label">Total Unit (Baik)</div>
            <div class="stat-value"><?php echo e($stats['total_baik']); ?></div>
        </div>
        <div class="stat-card rusak last">
            <div class="stat-label">Total Unit (Rusak)</div>
            <div class="stat-value"><?php echo e($stats['total_rusak']); ?></div>
        </div>
    </div>

    <div class="panel">
        <h2><?php if ($isEdit) { echo 'Edit Barang'; } else { echo 'Tambah Barang'; } ?></h2>
        <form method="post" action="<?php echo e($formAction); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?php echo e($formData['id']); ?>">

            <div class="form-row">
                <div class="form-col">
                    <label for="kode_barang">Kode Barang *</label>
                    <input type="text" id="kode_barang" name="kode_barang" maxlength="10" required value="<?php echo e($formData['kode_barang']); ?>">
                </div>
                <div class="form-col right">
                    <label for="nama_barang">Nama Barang *</label>
                    <input type="text" id="nama_barang" name="nama_barang" maxlength="100" required value="<?php echo e($formData['nama_barang']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label for="kategori">Kategori *</label>
                    <input type="text" id="kategori" name="kategori" maxlength="30" required value="<?php echo e($formData['kategori']); ?>">
                </div>
                <div class="form-col right">
                    <label for="jumlah">Jumlah *</label>
                    <input type="number" id="jumlah" name="jumlah" min="0" step="1" required value="<?php echo e($formData['jumlah']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <label>Kondisi *</label>
                    <div class="radio-group">
                        <?php foreach ($kondisiList as $k) { ?>
                            <label>
                                <input type="radio" name="kondisi" value="<?php echo e($k); ?>" <?php if ($formData['kondisi'] == $k) { echo 'checked'; } ?> required>
                                <?php echo e($k); ?>
                            </label>
                        <?php } ?>
                    </div>
                </div>
                <div class="form-col right">
                    <label for="tanggal_masuk">Tanggal Masuk *</label>
                    <input type="date" id="tanggal_masuk" name="tanggal_masuk" required max="<?php echo e($today); ?>" value="<?php echo e($formData['tanggal_masuk']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-col full">
                    <label for="keterangan">Keterangan</label>
                    <textarea id="keterangan" name="keterangan"><?php echo e($formData['keterangan']); ?></textarea>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary"><?php if ($isEdit) { echo 'Simpan Perubahan'; } else { echo 'Tambah Data'; } ?></button>
                <button type="reset" class="btn btn-secondary">Reset</button>
                <?php if ($isEdit) { ?>
                    <a class="btn btn-secondary" href="<?php echo e($formAction); ?>">Batal Edit</a>
                <?php } ?>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2>Pencarian &amp; Filter</h2>
        <form method="get" action="index.php">
            <div class="filter-grid">
                <div class="filter-item">
                    <label for="q">Cari Nama Barang</label>
                    <input type="text" id="q" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Ketik nama...">
                </div>
                <div class="filter-item">
                    <label for="f_kategori">Kategori</label>
                    <input type="text" id="f_kategori" name="kategori" maxlength="30" value="<?php echo e($filters['kategori']); ?>" placeholder="Cari kategori...">
                </div>
                <div class="filter-item">
                    <label for="f_kondisi">Kondisi</label>
                    <select id="f_kondisi" name="kondisi">
                        <option value="">Semua</option>
                        <?php foreach ($kondisiList as $k) { ?>
                            <option value="<?php echo e($k); ?>" <?php if ($filters['kondisi'] == $k) { echo 'selected'; } ?>><?php echo e($k); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="tgl_dari">Tanggal Dari</label>
                    <input type="date" id="tgl_dari" name="tgl_dari" value="<?php echo e($filters['tgl_dari']); ?>">
                </div>
                <div class="filter-item last">
                    <label for="tgl_sampai">Tanggal Sampai</label>
                    <input type="date" id="tgl_sampai" name="tgl_sampai" value="<?php echo e($filters['tgl_sampai']); ?>">
                </div>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                <a class="btn btn-secondary" href="<?php echo e($resetUrl); ?>">Reset Filter</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2>Daftar Inventaris</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Kondisi</th>
                        <th>Tanggal Masuk</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($items)) { ?>
                    <tr>
                        <td colspan="9" class="muted">Data tidak ditemukan.</td>
                    </tr>
                <?php } else { ?>
                    <?php $no = 1; ?>
                    <?php foreach ($items as $row) { ?>
                        <tr>
                            <td><?php echo $no; $no++; ?></td>
                            <td><?php echo e($row['kode_barang']); ?></td>
                            <td><?php echo e($row['nama_barang']); ?></td>
                            <td><?php echo e($row['kategori']); ?></td>
                            <td><?php echo e($row['jumlah']); ?></td>
                            <td>
                                <span class="badge <?php if ($row['kondisi'] == 'Baik') { echo 'badge-baik'; } else { echo 'badge-rusak'; } ?>">
                                    <?php echo e($row['kondisi']); ?>
                                </span>
                            </td>
                            <td><?php echo e($row['tanggal_masuk']); ?></td>
                            <td><?php echo e($row['keterangan']); ?></td>
                            <td class="col-aksi">
                                <?php
                                    $editParams = $filterParams;
                                    $editParams['edit'] = $row['id'];
                                    $editUrl = 'index.php?' . http_build_query($editParams);
                                ?>
                                <a class="btn btn-warning btn-sm" href="<?php echo e($editUrl); ?>">Edit</a>
                                <form method="post" action="<?php echo e($formAction); ?>" class="inline-form" onsubmit="return confirm('Yakin ingin menghapus data ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo e($row['id']); ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
