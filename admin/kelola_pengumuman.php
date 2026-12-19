<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin']) && (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin')) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

$adminId = (int) ($_SESSION['user_id'] ?? 0);
if ($adminId <= 0) {
    $adminRows = $db->getWhere('users', ['role' => 'admin']);
    $adminId = (int) ($adminRows[0]['id'] ?? 0);
}

$pesan = '';
$tipePesan = 'success';

// 1. tambah atau edit pengumuman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengumuman'])) {
    $editId  = (int) ($_POST['edit_id'] ?? 0);
    $judul   = trim($_POST['title'] ?? '');
    $isi     = trim($_POST['content'] ?? '');

    if ($judul === '' || $isi === '') {
        $pesan = 'Judul dan isi pengumuman wajib diisi.';
        $tipePesan = 'danger';
    } elseif ($adminId <= 0 && $editId <= 0) {
        $pesan = 'Data akun admin tidak ditemukan.';
        $tipePesan = 'danger';
    } else {
        if ($editId > 0) {
            $ok = $db->save('announcements', [
                'title'   => $judul,
                'content' => $isi,
            ], ['id' => $editId]);
            $pesan = $ok ? 'Pengumuman berhasil diperbarui.' : 'Gagal memperbarui pengumuman.';
            $tipePesan = $ok ? 'success' : 'danger';
        } else {
            $ok = $db->insert('announcements', [
                'admin_id' => $adminId,
                'title'    => $judul,
                'content'  => $isi,
            ]);
            $pesan = $ok ? 'Pengumuman berhasil dipublikasikan.' : 'Gagal mempublikasikan pengumuman.';
            $tipePesan = $ok ? 'success' : 'danger';
        }
    }
}

// 2. hapus pngumuman
if (isset($_GET['hapus'])) {
    $hapusId = (int) $_GET['hapus'];
    if ($hapusId > 0) {
        $terhapus = $db->del('announcements', ['id' => $hapusId]);
        $pesan = $terhapus ? 'Pengumuman berhasil dihapus.' : 'Gagal menghapus pengumuman.';
        $tipePesan = $terhapus ? 'success' : 'danger';
    }
}

// 3. ambil data pengumuman buat mode edit (klo ada)
$dataEdit = null;
if (isset($_GET['edit'])) {
    $editParamId = (int) $_GET['edit'];
    if ($editParamId > 0) {
        $rowEdit = $db->get('announcements', ['id' => $editParamId]);
        if ($rowEdit) {
            $dataEdit = $rowEdit;
        }
    }
}

// 4. ambil smua dftar pngumuman
$daftarPengumuman = [];
try {
    $daftarPengumuman = $db->sql("
        SELECT a.id, a.admin_id, a.title, a.content, a.created_at, u.full_name AS admin_name
        FROM announcements a
        LEFT JOIN users u ON a.admin_id = u.id
        ORDER BY a.created_at DESC, a.id DESC
    ");
} catch (Exception $e) {
    $daftarPengumuman = [];
}
?>

<script>
function konfirmasiHapusPengumuman(id) {
  if (confirm("Yakin ingin menghapus pengumuman ini?")) {
    window.location.assign("./?page=kelola_pengumuman&hapus=" + id);
  }
}
</script>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Kelola Pengumuman</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Kelola Pengumuman</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">

    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- form buat / edit pengumuman -->
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white py-3">
            <h5 class="card-title fw-bold mb-0">
              <?= $dataEdit ? 'Edit Pengumuman' : 'Buat Pengumuman Baru'; ?>
            </h5>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <form method="post" action="./?page=kelola_pengumuman">
              <input type="hidden" name="edit_id" value="<?= (int) ($dataEdit['id'] ?? 0); ?>">

              <div class="mb-3">
                <label for="title" class="form-label">Judul Pengumuman</label>
                <input
                  type="text"
                  name="title"
                  id="title"
                  class="form-control"
                  placeholder="Contoh: Pemeliharaan & Shutdown Sementara Sistem"
                  value="<?= htmlspecialchars($dataEdit['title'] ?? ''); ?>"
                  required
                >
              </div>

              <div class="mb-3">
                <label for="content" class="form-label">Isi Informasi / Pemberitahuan</label>
                <textarea
                  name="content"
                  id="content"
                  rows="5"
                  class="form-control"
                  placeholder="Tuliskan detail jadwal shutdown/maintenance, jam operasional, atau informasi penting lainnya..."
                  required
                ><?= htmlspecialchars($dataEdit['content'] ?? ''); ?></textarea>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" name="simpan_pengumuman" class="btn btn-primary w-100">
                  <i class="bi bi-send me-1"></i><?= $dataEdit ? 'Simpan Perubahan' : 'Publikasikan'; ?>
                </button>
                <?php if ($dataEdit): ?>
                  <a href="./?page=kelola_pengumuman" class="btn btn-outline-secondary">Batal</a>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- dftar pngumuman -->
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white py-3">
            <h5 class="card-title fw-bold mb-0">Daftar Pengumuman Aktif</h5>
          </div>
          <div class="card-body">
            <?php if (empty($daftarPengumuman)): ?>
              <div class="text-center py-4 text-muted">
                Belum ada pengumuman yang dibuat.
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width: 50px;">No</th>
                      <th>Judul & Isi</th>
                      <th style="width: 150px;">Tanggal</th>
                      <th style="width: 110px;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($daftarPengumuman as $no => $item): ?>
                      <?php
                        $tgl = !empty($item['created_at'])
                            ? date('d M Y, H:i', strtotime($item['created_at'])) . ' WIB'
                            : '-';
                      ?>
                      <tr>
                        <td><?= $no + 1; ?></td>
                        <td>
                          <div class="fw-bold"><?= htmlspecialchars($item['title']); ?></div>
                          <div class="small text-muted mt-1" style="white-space: pre-line;"><?= htmlspecialchars($item['content']); ?></div>
                          <div class="small text-secondary mt-1">Oleh: <?= htmlspecialchars($item['admin_name'] ?? 'Admin studYUK'); ?></div>
                        </td>
                        <td class="small text-muted"><?= htmlspecialchars($tgl); ?></td>
                        <td>
                          <div class="d-flex gap-1">
                            <a href="./?page=kelola_pengumuman&edit=<?= (int) $item['id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                              <i class="bi bi-pencil"></i>
                            </a>
                            <a href="javascript:konfirmasiHapusPengumuman(<?= (int) $item['id']; ?>)" class="btn btn-sm btn-outline-danger" title="Hapus">
                              <i class="bi bi-trash"></i>
                            </a>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!--end::App Content-->