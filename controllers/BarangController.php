<?php
class BarangController
{
    private $model;
    private $kondisiList = array('Baik', 'Rusak');

    public function __construct($model)
    {
        $this->model = $model;
    }

    public function handleRequest()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
        }

        $filters = $this->getFiltersFromRequest();
        $sort = $this->getSortFromRequest();

        // Cek edit: jika id diminta tapi data tidak ada, tampilkan pesan
        $editData = null;
        $editId = 0;
        if (isset($_GET['edit'])) {
            $editId = (int)$_GET['edit'];
        }
        if ($editId > 0) {
            $editData = $this->model->getById($editId);
            if (!$editData) {
                $this->setFlash('error', 'Data tidak ditemukan.');
            }
        }

        $flash = null;
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
        }
        $old = array();
        if (isset($_SESSION['old'])) {
            $old = $_SESSION['old'];
        }
        $errors = array();
        if (isset($_SESSION['errors'])) {
            $errors = $_SESSION['errors'];
        }
        unset($_SESSION['flash'], $_SESSION['old'], $_SESSION['errors']);

        return array(
            'items' => $this->model->getAll($filters, $sort),
            'stats' => $this->model->getStats($filters),
            'filters' => $filters,
            'sort' => $sort,
            'editData' => $editData,
            'kondisiList' => $this->kondisiList,
            'flash' => $flash,
            'old' => $old,
            'errors' => $errors,
        );
    }

    private function handlePost()
    {
        $action = '';
        if (isset($_POST['action'])) {
            $action = $_POST['action'];
        }

        if ($action == 'save') {
            $this->save();
        } elseif ($action == 'delete') {
            $id = 0;
            if (isset($_POST['id'])) {
                $id = (int)$_POST['id'];
            }
            if ($id > 0 && $this->model->delete($id)) {
                $this->setFlash('success', 'Data barang berhasil dihapus.');
            } else {
                $this->setFlash('error', 'Data barang gagal dihapus atau tidak ditemukan.');
            }
            $this->redirectWithFilters();
        }
    }

    private function save()
    {
        $id = 0;
        if (isset($_POST['id'])) {
            $id = (int)$_POST['id'];
        }
        $input = $this->collectInput();

        $excludeId = null;
        if ($id > 0) {
            $excludeId = $id;
        }
        $errors = $this->validate($input, $excludeId);

        if (count($errors) > 0) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = $input;
            $this->setFlash('error', 'Periksa kembali input Anda.');
            $query = $this->buildFilterQueryString();
            $editPart = '';
            if ($id > 0) {
                $editPart = 'edit=' . $id;
            }
            $location = 'index.php';
            if ($editPart != '' || $query != '') {
                $parts = array();
                if ($editPart != '') { $parts[] = $editPart; }
                if ($query != '') { $parts[] = $query; }
                $location .= '?' . implode('&', $parts);
            }
            header('Location: ' . $location);
            exit;
        }

        $data = array(
            'kode_barang' => $input['kode_barang'],
            'nama_barang' => $input['nama_barang'],
            'kategori' => $input['kategori'],
            'jumlah' => (int)$input['jumlah'],
            'kondisi' => $input['kondisi'],
            'tanggal_masuk' => $input['tanggal_masuk'],
            'keterangan' => $input['keterangan'],
        );

        $ok = false;
        if ($id > 0) {
            $ok = $this->model->update($id, $data);
            if ($ok) {
                $msg = 'Data barang berhasil diperbarui.';
            } else {
                $msg = 'Data barang gagal diperbarui.';
            }
        } else {
            $ok = $this->model->insert($data);
            if ($ok) {
                $msg = 'Data barang berhasil ditambahkan.';
            } else {
                $msg = 'Data barang gagal ditambahkan.';
            }
        }

        if ($ok) {
            $this->setFlash('success', $msg);
        } else {
            $this->setFlash('error', $msg);
        }
        $this->redirectWithFilters();
    }

    private function collectInput()
    {
        $kode = '';
        if (isset($_POST['kode_barang'])) { $kode = trim($_POST['kode_barang']); }
        $nama = '';
        if (isset($_POST['nama_barang'])) { $nama = trim($_POST['nama_barang']); }
        $kategori = '';
        if (isset($_POST['kategori'])) { $kategori = trim($_POST['kategori']); }
        $jumlah = '';
        if (isset($_POST['jumlah'])) { $jumlah = trim($_POST['jumlah']); }
        $kondisi = '';
        if (isset($_POST['kondisi'])) { $kondisi = trim($_POST['kondisi']); }
        $tanggal = '';
        if (isset($_POST['tanggal_masuk'])) { $tanggal = trim($_POST['tanggal_masuk']); }
        $ket = '';
        if (isset($_POST['keterangan'])) { $ket = trim($_POST['keterangan']); }

        return array(
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'kategori' => $kategori,
            'jumlah' => $jumlah,
            'kondisi' => $kondisi,
            'tanggal_masuk' => $tanggal,
            'keterangan' => $ket,
        );
    }

    // Validasi input form
    private function validate($input, $excludeId = null)
    {
        $errors = array();

        if ($input['kode_barang'] == '') {
            $errors[] = 'Kode barang wajib diisi dan tidak boleh hanya spasi.';
        } elseif (strlen($input['kode_barang']) > 10) {
            $errors[] = 'Kode barang maksimal 10 karakter.';
        } elseif ($this->model->existsKode($input['kode_barang'], $excludeId)) {
            $errors[] = 'Kode barang sudah digunakan.';
        }

        if ($input['nama_barang'] == '') {
            $errors[] = 'Nama barang wajib diisi dan tidak boleh hanya spasi.';
        }

        if ($input['kategori'] == '') {
            $errors[] = 'Kategori wajib diisi dan tidak boleh hanya spasi.';
        } elseif (strlen($input['kategori']) > 30) {
            $errors[] = 'Kategori maksimal 30 karakter.';
        }

        // Jumlah harus bilangan bulat >= 0
        if ($input['jumlah'] == '' || filter_var($input['jumlah'], FILTER_VALIDATE_INT) === false) {
            $errors[] = 'Jumlah harus berupa bilangan bulat.';
        } elseif ((int)$input['jumlah'] < 0) {
            $errors[] = 'Jumlah tidak boleh kurang dari 0.';
        }

        if ($input['kondisi'] == '' || !in_array($input['kondisi'], $this->kondisiList, true)) {
            $errors[] = 'Kondisi wajib dipilih (Baik/Rusak).';
        }

        if ($input['tanggal_masuk'] == '') {
            $errors[] = 'Tanggal masuk wajib diisi.';
        } else {
            if (!$this->isValidDate($input['tanggal_masuk'])) {
                $errors[] = 'Format tanggal masuk tidak valid.';
            } else {
                // Tidak boleh di masa depan
                if ($input['tanggal_masuk'] > date('Y-m-d')) {
                    $errors[] = 'Tanggal masuk tidak boleh di masa depan.';
                }
            }
        }

        return $errors;
    }

    private function isValidDate($date)
    {
        $parts = explode('-', $date);
        if (count($parts) != 3) {
            return false;
        }
        $y = (int)$parts[0];
        $m = (int)$parts[1];
        $d = (int)$parts[2];
        if (!checkdate($m, $d, $y)) {
            return false;
        }
        // pastikan format persis Y-m-d
        if ($date !== sprintf('%04d-%02d-%02d', $y, $m, $d)) {
            return false;
        }
        return true;
    }

    private function getFiltersFromRequest()
    {
        $q = '';
        if (isset($_GET['q'])) { $q = trim($_GET['q']); }
        $kategori = '';
        if (isset($_GET['kategori'])) { $kategori = trim($_GET['kategori']); }
        $kondisi = '';
        if (isset($_GET['kondisi'])) { $kondisi = trim($_GET['kondisi']); }
        $tgl_dari = '';
        if (isset($_GET['tgl_dari'])) { $tgl_dari = trim($_GET['tgl_dari']); }
        $tgl_sampai = '';
        if (isset($_GET['tgl_sampai'])) { $tgl_sampai = trim($_GET['tgl_sampai']); }

        // Abaikan format tanggal filter yang tidak valid
        if ($tgl_dari != '' && !$this->isValidDate($tgl_dari)) {
            $tgl_dari = '';
        }
        if ($tgl_sampai != '' && !$this->isValidDate($tgl_sampai)) {
            $tgl_sampai = '';
        }

        // Validasi rentang tanggal: dari tidak boleh lebih besar dari sampai
        $rangeError = false;
        if ($tgl_dari != '' && $tgl_sampai != '' && $tgl_dari > $tgl_sampai) {
            $rangeError = true;
            $tgl_dari = '';
            $tgl_sampai = '';
        }

        // Simpan pesan error rentang sekali per request (agar tidak menimpa flash lain berulang)
        if ($rangeError && !isset($_SESSION['flash'])) {
            $this->setFlash('error', 'Rentang tanggal tidak valid: "Tanggal Dari" tidak boleh lebih besar dari "Tanggal Sampai".');
        }

        return array(
            'q' => $q,
            'kategori' => $kategori,
            'kondisi' => $kondisi,
            'tgl_dari' => $tgl_dari,
            'tgl_sampai' => $tgl_sampai,
        );
    }

    private function getSortFromRequest()
    {
        $by = 'id';
        if (isset($_GET['sort'])) { $by = trim($_GET['sort']); }
        $dir = 'DESC';
        if (isset($_GET['dir'])) { $dir = trim($_GET['dir']); }
        return array('by' => $by, 'dir' => $dir);
    }

    private function buildFilterQueryString()
    {
        $filters = $this->getFiltersFromRequest();
        $params = array();
        foreach ($filters as $k => $v) {
            if ($v != '') {
                $params[$k] = $v;
            }
        }
        return http_build_query($params);
    }

    private function redirectWithFilters()
    {
        $qs = $this->buildFilterQueryString();
        $location = 'index.php';
        if ($qs != '') {
            $location .= '?' . $qs;
        }
        header('Location: ' . $location);
        exit;
    }

    private function setFlash($type, $message)
    {
        $_SESSION['flash'] = array('type' => $type, 'message' => $message);
    }
}
