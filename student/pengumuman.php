<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isStudentSession = isset($_SESSION['student']) || (strtolower((string) ($_SESSION['role'] ?? '')) === 'student');
if (!isset($_SESSION['user_id']) || !$isStudentSession) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

// ambil smua pengumuman dari trbaru ke trlama
$pengumuman_list = [];
try {
    $pengumuman_list = $db->sql("
        SELECT a.id, a.title, a.content, a.created_at, u.full_name AS admin_name
        FROM announcements a
        LEFT JOIN users u ON a.admin_id = u.id
        ORDER BY a.created_at DESC, a.id DESC
    ");
} catch (Exception $e) {
    $pengumuman_list = [];
}
?>

<!--begin::App Content Header-->
<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6">
        <h3 class="mb-0">Pengumuman</h3>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Pengumuman</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<!--end::App Content Header-->

<!--begin::App Content-->
<div class="app-content">
  <div class="container-fluid">

    <?php if (empty($pengumuman_list)): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
          <i class="bi bi-megaphone text-muted" style="font-size: 2.5rem;"></i>
          <h5 class="mt-3 mb-1 fw-bold">Belum ada pengumuman</h5>
          <p class="text-muted mb-0">Pengumuman kosong. Informasi terbaru dari admin akan muncul di halaman ini.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($pengumuman_list as $index => $item): ?>
          <?php
            $is_terbaru = ($index === 0);
            $tanggal    = !empty($item['created_at']) ? date('d M Y, H:i', strtotime($item['created_at'])) . ' WIB' : '-';
            $admin_nama = !empty($item['admin_name']) ? $item['admin_name'] : 'Admin studYUK';
          ?>
          <div class="col-12">
            <div class="card shadow-sm <?= $is_terbaru ? 'border-primary border-2' : 'border-0'; ?>">
              <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                  <i class="bi bi-megaphone-fill <?= $is_terbaru ? 'text-primary' : 'text-secondary'; ?>"></i>
                  <h5 class="card-title fw-bold mb-0"><?= htmlspecialchars($item['title']); ?></h5>
                  <?php if ($is_terbaru): ?>
                    <span class="badge text-bg-primary">Terbaru</span>
                  <?php endif; ?>
                </div>
                <div class="ms-auto d-flex align-items-center gap-2 flex-shrink-0">
                  <small class="text-muted">
                    <i class="bi bi-clock me-1"></i><?= htmlspecialchars($tanggal); ?>
                  </small>
                  <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                      <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                      <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
                    </button>
                  </div>
                </div>
              </div>
              <div class="card-body">
                <p class="card-text mb-0" style="white-space: pre-line;"><?= htmlspecialchars($item['content']); ?></p>
              </div>
              <div class="card-footer bg-light py-2">
                <small class="text-muted">
                  <i class="bi bi-person-shield me-1"></i>Diposting oleh: <strong><?= htmlspecialchars($admin_nama); ?></strong>
                </small>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<!--end::App Content-->