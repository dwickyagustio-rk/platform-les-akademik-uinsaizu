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

$pesan = '';
$tipe  = 'success';

// proses persetujuan atau penolakan penarikan saldo tutor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_penarikan'])) {
    $withdrawalId = (int) ($_POST['withdrawal_id'] ?? 0);
    $keputusan    = $_POST['keputusan'] ?? '';

    if ($withdrawalId <= 0 || !in_array($keputusan, ['setujui', 'tolak'], true)) {
        $pesan = 'Data penarikan tidak valid.';
        $tipe  = 'danger';
    } else {
        try {
            $wRow = $db->get('withdrawals', ['id' => $withdrawalId]);
            $stSekarang = strtolower((string) ($wRow['status'] ?? ''));

            if (!$wRow || $stSekarang !== 'pending') {
                $pesan = 'Pengajuan penarikan sudah diproses atau tidak ditemukan.';
                $tipe  = 'warning';
            } else {
                $tutorId = (int) ($wRow['tutor_id'] ?? 0);
                $nominal = (float) ($wRow['amount'] ?? 0);
                $tujuan  = addslashes((string) ($wRow['bank_or_ewallet'] ?? '-') . ' - ' . (string) ($wRow['account_number'] ?? '-'));

                if ($keputusan === 'setujui') {
                    $okW = $db->save('withdrawals', [
                        'status'       => 'approved',
                        'processed_at' => date('Y-m-d H:i:s'),
                    ], ['id' => $withdrawalId]);

                    $pesan = $okW ? 'Penarikan saldo tutor berhasil disetujui.' : 'Gagal menyetujui penarikan.';
                    $tipe  = $okW ? 'success' : 'danger';
                } else {
                    $okW = $db->save('withdrawals', [
                        'status'       => 'rejected',
                        'processed_at' => date('Y-m-d H:i:s'),
                    ], ['id' => $withdrawalId]);

                    if ($okW && $tutorId > 0 && $nominal > 0) {
                        $profilT = $db->get('tutor_profiles', ['user_id' => $tutorId]);
                        if ($profilT) {
                            $saldoKini = (float) ($profilT['balance'] ?? 0);
                            $db->save('tutor_profiles', ['balance' => $saldoKini + $nominal], ['user_id' => $tutorId]);
                        }
                        $db->insert('balance_mutations', [
                            'tutor_id'    => $tutorId,
                            'type'        => 'credit',
                            'amount'      => $nominal,
                            'description' => "Pengembalian saldo penarikan ditolak ({$tujuan})",
                        ]);
                    }

                    $pesan = $okW ? 'Penarikan ditolak dan saldo telah dikembalikan ke akun tutor.' : 'Gagal menolak penarikan.';
                    $tipe  = $okW ? 'warning' : 'danger';
                }
            }
        } catch (Exception $e) {
            $pesan = 'Terjadi kesalahan saat memproses penarikan.';
            $tipe  = 'danger';
        }
    }
}

$totalMasukKotor = 0;
$pendapatanAdmin = 0;
$daftarTarik     = [];
$riwayatVerified = [];

try {
    $rowKeuangan = $db->sql("
        SELECT
            COALESCE(SUM(total_amount), 0) AS kotor,
            COALESCE(SUM(platform_fee), 0) AS fee_admin
        FROM payments
        WHERE status = 'verified'
    ");
    $totalMasukKotor = (float) ($rowKeuangan[0]['kotor'] ?? 0);
    $pendapatanAdmin = (float) ($rowKeuangan[0]['fee_admin'] ?? 0);

    $daftarTarik = $db->sql("
        SELECT w.*, u.full_name AS nama_tutor, u.nim AS nim_tutor
        FROM withdrawals w
        LEFT JOIN users u ON w.tutor_id = u.id
        ORDER BY FIELD(w.status, 'pending', 'approved', 'rejected'), w.id DESC
    ");

    $riwayatVerified = $db->sql("
        SELECT
            p.id,
            p.total_amount,
            p.platform_fee,
            p.tutor_net_income,
            p.verified_at,
            b.booking_code,
            b.subject_topic,
            t.full_name AS nama_tutor
        FROM payments p
        LEFT JOIN bookings b ON p.booking_id = b.id
        LEFT JOIN users t ON b.tutor_id = t.id
        WHERE p.status = 'verified'
        ORDER BY p.id DESC
    ");
} catch (Exception $e) {
    $daftarTarik = [];
    $riwayatVerified = [];
}
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Kelola Keuangan</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Kelola Keuangan</li>
        </ol>
      </div>
    </div>
  </div>
</div>
<div class="app-content">
  <div class="container-fluid">
    <?php if ($pesan !== ''): ?>
      <div class="alert alert-<?= htmlspecialchars($tipe); ?> alert-dismissible fade show">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3>Rp <?= number_format($pendapatanAdmin, 0, ',', '.'); ?></h3>
            <p>Pendapatan Admin (Platform Fee)</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-bank2"></i></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="small-box text-bg-info shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3>Rp <?= number_format($totalMasukKotor, 0, ',', '.'); ?></h3>
            <p>Total Pembayaran Terverifikasi</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-cash-stack"></i></div>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title fw-bold mb-0">Pengajuan Penarikan Saldo Tutor</h5>
        <div class="card-tools ms-auto">
          <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
            <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
            <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
          </button>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($daftarTarik)): ?>
          <div class="text-center py-3 text-muted">Belum ada pengajuan penarikan saldo dari tutor.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Tutor</th>
                  <th>Tujuan Rekening / E-Wallet</th>
                  <th class="text-end">Nominal</th>
                  <th class="text-center" style="width: 120px;">Status</th>
                  <th class="text-center" style="width: 160px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarTarik as $no => $w): ?>
                  <?php
                    $stW = strtolower((string) ($w['status'] ?? 'pending'));
                    $badgeW = $stW === 'approved' ? 'success' : ($stW === 'rejected' ? 'danger' : 'warning');
                    $labelW = $stW === 'approved' ? 'Disetujui' : ($stW === 'rejected' ? 'Ditolak' : 'Menunggu');
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <div class="fw-semibold"><?= htmlspecialchars($w['nama_tutor'] ?? '-'); ?></div>
                      <small class="text-muted"><?= htmlspecialchars($w['nim_tutor'] ?? ''); ?></small>
                    </td>
                    <td>
                      <strong><?= htmlspecialchars($w['bank_or_ewallet'] ?? '-'); ?></strong> - <?= htmlspecialchars($w['account_number'] ?? '-'); ?><br>
                      <small class="text-muted">a.n. <?= htmlspecialchars($w['account_name'] ?? '-'); ?></small>
                    </td>
                    <td class="text-end fw-semibold">Rp <?= number_format((float) ($w['amount'] ?? 0), 0, ',', '.'); ?></td>
                    <td class="text-center"><span class="badge text-bg-<?= $badgeW; ?>"><?= htmlspecialchars($labelW); ?></span></td>
                    <td class="text-center">
                      <?php if ($stW === 'pending'): ?>
                        <form method="post" class="d-flex gap-1 justify-content-center">
                          <input type="hidden" name="withdrawal_id" value="<?= (int) $w['id']; ?>">
                          <input type="hidden" name="keputusan" value="">
                          <button type="submit" name="aksi_penarikan" value="1" onclick="this.form.keputusan.value='setujui'" class="btn btn-sm btn-success">
                            Setujui
                          </button>
                          <button type="submit" name="aksi_penarikan" value="1" onclick="if(confirm('Tolak penarikan ini dan kembalikan saldo tutor?')){ this.form.keputusan.value='tolak'; } else { return false; }" class="btn btn-sm btn-outline-danger">
                            Tolak
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="text-muted small">Sudah diproses</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title fw-bold mb-0">Rincian Pembayaran Terverifikasi</h5>
        <div class="card-tools ms-auto">
          <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
            <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
            <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
          </button>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($riwayatVerified)): ?>
          <div class="text-center py-3 text-muted">Belum ada pembayaran yang diverifikasi.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Kode & Kelas</th>
                  <th>Tutor</th>
                  <th class="text-end">Total Bayar</th>
                  <th class="text-end">Fee Admin</th>
                  <th class="text-end">Bersih Tutor</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatVerified as $no => $p): ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <code><?= htmlspecialchars($p['booking_code'] ?? '-'); ?></code><br>
                      <small class="text-muted"><?= htmlspecialchars($p['subject_topic'] ?? '-'); ?></small>
                    </td>
                    <td><?= htmlspecialchars($p['nama_tutor'] ?? '-'); ?></td>
                    <td class="text-end">Rp <?= number_format((float) ($p['total_amount'] ?? 0), 0, ',', '.'); ?></td>
                    <td class="text-end text-success fw-semibold">Rp <?= number_format((float) ($p['platform_fee'] ?? 0), 0, ',', '.'); ?></td>
                    <td class="text-end text-primary fw-semibold">Rp <?= number_format((float) ($p['tutor_net_income'] ?? 0), 0, ',', '.'); ?></td>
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