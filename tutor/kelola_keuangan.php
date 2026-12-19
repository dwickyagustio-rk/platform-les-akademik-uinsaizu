<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isTutorSession = isset($_SESSION['tutor']) || (strtolower((string) ($_SESSION['role'] ?? '')) === 'tutor');
if (!isset($_SESSION['user_id']) || !$isTutorSession) {
    header("location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

if (!isset($db)) {
    require_once '../config/config.php';
    $db = new Database();
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$pesan = '';
$tipePesan = 'success';
$minTarik = 15000;

$saldoTutor = 0;
$uangMasuk24Jam = 0;
$riwayatMutasi = [];
$riwayatTarik = [];

// proses pengajuan penarikan saldo tutor ke tabel withdrawals & balance_mutations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_tarik']) && $userId > 0) {
    $nominalTarik = (float) ($_POST['amount'] ?? 0);
    $bankEwallet  = trim($_POST['bank_or_ewallet'] ?? '');
    $noRekening   = trim($_POST['account_number'] ?? '');
    $atasNama     = trim($_POST['account_name'] ?? '');

    try {
        $profilCek = $db->get('tutor_profiles', ['user_id' => $userId]);
        $saldoSaatIni = (float) ($profilCek['balance'] ?? 0);

        if ($bankEwallet === '' || $noRekening === '' || $atasNama === '') {
            $pesan = 'Nominal, bank/e-wallet, nomor rekening/akun, dan atas nama wajib diisi.';
            $tipePesan = 'danger';
        } elseif ($nominalTarik < $minTarik) {
            $pesan = 'Minimum penarikan saldo adalah Rp ' . number_format($minTarik, 0, ',', '.') . '.';
            $tipePesan = 'danger';
        } elseif ($nominalTarik > $saldoSaatIni) {
            $pesan = 'Saldo tidak mencukupi untuk nominal penarikan tersebut.';
            $tipePesan = 'danger';
        } else {
            $saldoBaru = $saldoSaatIni - $nominalTarik;
            $okSaldo = $db->save('tutor_profiles', ['balance' => $saldoBaru], ['user_id' => $userId]);

            $okTarik = $db->insert('withdrawals', [
                'tutor_id'        => $userId,
                'amount'          => $nominalTarik,
                'bank_or_ewallet' => $bankEwallet,
                'account_number'  => $noRekening,
                'account_name'    => $atasNama,
                'status'          => 'pending',
            ]);

            $okMutasi = $db->insert('balance_mutations', [
                'tutor_id'    => $userId,
                'type'        => 'debit',
                'amount'      => $nominalTarik,
                'description' => "Penarikan saldo ke {$bankEwallet} ({$noRekening} a.n. {$atasNama})",
            ]);

            if ($okSaldo && $okTarik && $okMutasi) {
                $pesan = 'Pengajuan penarikan saldo berhasil dikirim dan menunggu diproses.';
                $tipePesan = 'success';
            } else {
                $pesan = 'Gagal menyimpan pengajuan penarikan saldo.';
                $tipePesan = 'danger';
            }
        }
    } catch (Exception $e) {
        $pesan = 'Terjadi kesalahan saat memproses penarikan saldo.';
        $tipePesan = 'danger';
    }
}

if ($userId > 0) {
    try {
        $riwayatMutasi = $db->sql("
            SELECT *
            FROM balance_mutations
            WHERE tutor_id = {$userId}
            ORDER BY id DESC
        ");
    } catch (Exception $e) {
        $riwayatMutasi = [];
    }

    try {
        $profilTutor = $db->get('tutor_profiles', ['user_id' => $userId]);
        $saldoTutor = (float) ($profilTutor['balance'] ?? 0);

        // klo smua riwayat mutasi udah diapus tapi saldo profil masih sisa, reset ke 0
        if (empty($riwayatMutasi) && $saldoTutor !== 0.0 && $profilTutor) {
            $db->save('tutor_profiles', ['balance' => 0], ['user_id' => $userId]);
            $saldoTutor = 0;
        }
    } catch (Exception $e) {
        $saldoTutor = 0;
    }

    try {
        $rowMasuk = $db->sql("
            SELECT COALESCE(SUM(amount), 0) AS total
            FROM balance_mutations
            WHERE tutor_id = {$userId}
              AND type = 'credit'
              AND description LIKE 'Pendapatan bersih kelas%'
              AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $uangMasuk24Jam = (float) ($rowMasuk[0]['total'] ?? 0);
    } catch (Exception $e) {
        $uangMasuk24Jam = 0;
    }

    try {
        $riwayatTarik = $db->sql("
            SELECT *
            FROM withdrawals
            WHERE tutor_id = {$userId}
            ORDER BY id DESC
        ");
    } catch (Exception $e) {
        $riwayatTarik = [];
    }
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
      <div class="alert alert-<?= htmlspecialchars($tipePesan); ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- ringkasan saldo & uang masuk -->
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <div class="small-box shadow-sm rounded-3 mb-0" style="background-color: #134e4a; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($saldoTutor, 0, ',', '.'); ?></h3>
            <p>Saldo Tutor</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-cash-stack"></i></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="small-box shadow-sm rounded-3 mb-0" style="background-color: #0d9488; color: #fff;">
          <div class="inner">
            <h3>Rp <?= number_format($uangMasuk24Jam, 0, ',', '.'); ?></h3>
            <p>Uang Baru Masuk (24 Jam)</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-wallet2"></i></div>
        </div>
      </div>
    </div>

    <!-- form tarik saldo -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title fw-bold mb-0"><i class="bi bi-send me-1 text-primary"></i> Ajukan Penarikan Saldo</h5>
        <div class="card-tools ms-auto">
          <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
            <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
            <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
          </button>
        </div>
      </div>
      <div class="card-body">
        <form method="post" action="./?page=kelola_keuangan" class="row g-3">
          <div class="col-md-3">
            <label for="amount" class="form-label">Nominal (Rp)</label>
            <input type="number" name="amount" id="amount" class="form-control" min="<?= $minTarik; ?>" step="500" placeholder="Min. <?= $minTarik; ?>" required>
            <small class="text-muted">Minimum penarikan Rp <?= number_format($minTarik, 0, ',', '.'); ?></small>
          </div>
          <div class="col-md-3">
            <label for="bank_or_ewallet" class="form-label">Bank / E-Wallet</label>
            <input type="text" name="bank_or_ewallet" id="bank_or_ewallet" class="form-control" placeholder="Contoh: BSI / DANA" required>
          </div>
          <div class="col-md-3">
            <label for="account_number" class="form-label">No. Rekening / Akun</label>
            <input type="text" name="account_number" id="account_number" class="form-control" placeholder="Contoh: 7123456789" required>
          </div>
          <div class="col-md-3">
            <label for="account_name" class="form-label">Atas Nama</label>
            <input type="text" name="account_name" id="account_name" class="form-control" placeholder="Nama pemilik akun" required>
          </div>
          <div class="col-12">
            <button type="submit" name="ajukan_tarik" class="btn btn-primary">
              <i class="bi bi-cash me-1"></i> Ajukan Penarikan
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- riwayat penarikan saldo -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title fw-bold mb-0">Riwayat Penarikan Saldo</h5>
        <div class="card-tools ms-auto">
          <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
            <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
            <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
          </button>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($riwayatTarik)): ?>
          <div class="text-center py-3 text-muted">Belum ada pengajuan penarikan saldo.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Tanggal</th>
                  <th>Tujuan Akun</th>
                  <th class="text-end">Nominal</th>
                  <th class="text-center" style="width: 120px;">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatTarik as $no => $w): ?>
                  <?php
                    $stW = strtolower($w['status'] ?? 'pending');
                    $badgeW = $stW === 'approved' ? 'success' : ($stW === 'rejected' ? 'danger' : 'warning');
                    $tglW = !empty($w['created_at']) ? date('d M Y, H:i', strtotime($w['created_at'])) . ' WIB' : '-';
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td><?= htmlspecialchars($tglW); ?></td>
                    <td>
                      <strong><?= htmlspecialchars($w['bank_or_ewallet'] ?? '-'); ?></strong> - <?= htmlspecialchars($w['account_number'] ?? '-'); ?><br>
                      <small class="text-muted">a.n. <?= htmlspecialchars($w['account_name'] ?? '-'); ?></small>
                    </td>
                    <td class="text-end fw-semibold">Rp <?= number_format((float) ($w['amount'] ?? 0), 0, ',', '.'); ?></td>
                    <td class="text-center"><span class="badge text-bg-<?= $badgeW; ?>"><?= htmlspecialchars(ucfirst($stW)); ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- riwayat mutasi aldo -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title fw-bold mb-0">Riwayat Mutasi Saldo</h5>
        <div class="card-tools ms-auto">
          <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
            <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
            <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
          </button>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($riwayatMutasi)): ?>
          <div class="text-center py-3 text-muted">Belum ada riwayat mutasi saldo.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Tanggal</th>
                  <th>Keterangan</th>
                  <th class="text-end">Nominal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatMutasi as $no => $m): ?>
                  <?php
                    $isCredit = strtolower($m['type'] ?? 'credit') === 'credit';
                    $tglM = !empty($m['created_at']) ? date('d M Y, H:i', strtotime($m['created_at'])) . ' WIB' : '-';
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td><?= htmlspecialchars($tglM); ?></td>
                    <td><?= htmlspecialchars($m['description'] ?? '-'); ?></td>
                    <td class="text-end fw-semibold <?= $isCredit ? 'text-success' : 'text-danger'; ?>">
                      <?= $isCredit ? '+' : '-'; ?> Rp <?= number_format((float) ($m['amount'] ?? 0), 0, ',', '.'); ?>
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