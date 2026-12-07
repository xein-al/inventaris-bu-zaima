<?php
class Barang
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    // Mengikat parameter ke prepared statement (untuk filter dinamis)
    private function bindParams($stmt, $types, $params)
    {
        if ($types == '') {
            return;
        }
        $bind = array();
        $bind[] = $types;
        for ($i = 0; $i < count($params); $i++) {
            $bind[] = &$params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }

    public function getAll($filters = array(), $sort = array())
    {
        $filterData = $this->buildFilter($filters);
        $where = $filterData['where'];
        $types = $filterData['types'];
        $params = $filterData['params'];
        $orderBy = $this->buildOrderBy($sort);

        $sql = "SELECT id, kode_barang, nama_barang, kategori, jumlah, kondisi, tanggal_masuk, keterangan
                FROM barang $where $orderBy";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return array();
        }
        $this->bindParams($stmt, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        $stmt->close();
        return $rows;
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM barang WHERE id = ?");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = null;
        if ($result) {
            $row = $result->fetch_assoc();
        }
        $stmt->close();
        if ($row) {
            return $row;
        }
        return null;
    }

    public function insert($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO barang (kode_barang, nama_barang, kategori, jumlah, kondisi, tanggal_masuk, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param(
            'sssisss',
            $data['kode_barang'],
            $data['nama_barang'],
            $data['kategori'],
            $data['jumlah'],
            $data['kondisi'],
            $data['tanggal_masuk'],
            $data['keterangan']
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE barang
             SET kode_barang = ?, nama_barang = ?, kategori = ?, jumlah = ?, kondisi = ?, tanggal_masuk = ?, keterangan = ?
             WHERE id = ?"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param(
            'sssisssi',
            $data['kode_barang'],
            $data['nama_barang'],
            $data['kategori'],
            $data['jumlah'],
            $data['kondisi'],
            $data['tanggal_masuk'],
            $data['keterangan'],
            $id
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM barang WHERE id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function existsKode($kode, $excludeId = null)
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT id FROM barang WHERE kode_barang = ? AND id <> ? LIMIT 1");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('si', $kode, $excludeId);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM barang WHERE kode_barang = ? LIMIT 1");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('s', $kode);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = false;
        if ($result && $result->num_rows > 0) {
            $exists = true;
        }
        $stmt->close();
        return $exists;
    }

    public function getStats($filters = array())
    {
        $filterData = $this->buildFilter($filters);
        $where = $filterData['where'];
        $types = $filterData['types'];
        $params = $filterData['params'];

        $sql = "SELECT
                    COUNT(*) AS jumlah_jenis,
                    COALESCE(SUM(jumlah), 0) AS total_unit,
                    COALESCE(SUM(CASE WHEN kondisi = 'Baik' THEN jumlah ELSE 0 END), 0) AS total_baik,
                    COALESCE(SUM(CASE WHEN kondisi = 'Rusak' THEN jumlah ELSE 0 END), 0) AS total_rusak
                FROM barang $where";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return array('jumlah_jenis' => 0, 'total_unit' => 0, 'total_baik' => 0, 'total_rusak' => 0);
        }
        $this->bindParams($stmt, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = null;
        if ($result) {
            $row = $result->fetch_assoc();
        }
        $stmt->close();
        if (!$row) {
            return array('jumlah_jenis' => 0, 'total_unit' => 0, 'total_baik' => 0, 'total_rusak' => 0);
        }
        return array(
            'jumlah_jenis' => (int)$row['jumlah_jenis'],
            'total_unit' => (int)$row['total_unit'],
            'total_baik' => (int)$row['total_baik'],
            'total_rusak' => (int)$row['total_rusak'],
        );
    }

    // Membangun WHERE untuk filter gabungan (semua input user memakai prepared statement)
    private function buildFilter($filters)
    {
        $conditions = array();
        $types = '';
        $params = array();

        $nama = '';
        if (isset($filters['q'])) {
            $nama = trim($filters['q']);
        }
        if ($nama !== '') {
            $conditions[] = 'nama_barang LIKE ?';
            $types .= 's';
            $params[] = '%' . $nama . '%';
        }

        $kategori = '';
        if (isset($filters['kategori'])) {
            $kategori = trim($filters['kategori']);
        }
        if ($kategori !== '') {
            $conditions[] = 'kategori LIKE ?';
            $types .= 's';
            $params[] = '%' . $kategori . '%';
        }

        $kondisi = '';
        if (isset($filters['kondisi'])) {
            $kondisi = trim($filters['kondisi']);
        }
        if ($kondisi !== '') {
            $conditions[] = 'kondisi = ?';
            $types .= 's';
            $params[] = $kondisi;
        }

        $tglDari = '';
        if (isset($filters['tgl_dari'])) {
            $tglDari = trim($filters['tgl_dari']);
        }
        if ($tglDari !== '') {
            $conditions[] = 'tanggal_masuk >= ?';
            $types .= 's';
            $params[] = $tglDari;
        }

        $tglSampai = '';
        if (isset($filters['tgl_sampai'])) {
            $tglSampai = trim($filters['tgl_sampai']);
        }
        if ($tglSampai !== '') {
            $conditions[] = 'tanggal_masuk <= ?';
            $types .= 's';
            $params[] = $tglSampai;
        }

        $where = '';
        if (count($conditions) > 0) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        return array('where' => $where, 'types' => $types, 'params' => $params);
    }

    private function buildOrderBy($sort)
    {
        $allowed = array(
            'id' => 'id',
            'nama_barang' => 'nama_barang',
            'jumlah' => 'jumlah',
            'tanggal_masuk' => 'tanggal_masuk',
        );
        $col = 'id';
        $dir = 'DESC';
        if (isset($sort['by']) && isset($allowed[$sort['by']])) {
            $col = $sort['by'];
        }
        if (isset($sort['dir'])) {
            $d = strtoupper($sort['dir']);
            if ($d == 'ASC' || $d == 'DESC') {
                $dir = $d;
            }
        }
        return 'ORDER BY ' . $allowed[$col] . ' ' . $dir;
    }
}
