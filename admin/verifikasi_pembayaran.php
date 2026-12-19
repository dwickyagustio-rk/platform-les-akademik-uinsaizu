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

// proses verifikasi atau penolakan pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_verifikasi'])) {
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? '';

    if ($paymentId <= 0 || $bookingId <= 0 || !in_array($keputusan, ['terima', 'tolak'], true)) {
        $pesan = 'Data verifikasi pembayaran tidak valid.';
        $tipe  = 'danger';
    } else {
        if ($keputusan === 'terima') {
            $payRow  = $db->get('payments', ['id' => $paymentId]);
            $bookRow = $db->get('bookings', ['id' => $bookingId]);
            $stLama  = strtolower((string) ($payRow['status'] ?? 'pending'));

            $okPay  = $db->save('payments', [
                'status'      => 'verified',
                'verified_at' => date('Y-m-d H:i:s'),
            ], ['id' => $paymentId]);
            $okBook = $db->save('bookings', ['status' => 'confirmed'], ['id' => $bookingId]);

            $tutorId  = (int) ($bookRow['tutor_id'] ?? 0);
            $netTutor = (float) ($payRow['tutor_net_income'] ?? 0);
            $kodeBook = (string) ($bookRow['booking_code'] ?? $bookingId);

            if ($okPay && $okBook && $stLama !== 'verified' && $tutorId > 0 && $netTutor > 0) {
                $safeKode = addslashes($kodeBook);
                $cekMutasi = $db->sql("
                    SELECT COUNT(*) AS jml
                    FROM balance_mutations
                    WHERE tutor_id = {$tutorId}
                      AND type = 'credit'
                      AND description LIKE '%Booking #{$safeKode}%'
                ");
                $sudahMasuk = (int) ($cekMutasi[0]['jml'] ?? 0) > 0;

                if (!$sudahMasuk) {
                    $profilT = $db->get('tutor_profiles', ['user_id' => $tutorId]);
                    if ($profilT) {
                        $saldoLama = (float) ($profilT['balance'] ?? 0);
                        $db->save('tutor_profiles', ['balance' => $saldoLama + $netTutor], ['user_id' => $tutorId]);
                    }
                    $db->insert('balance_mutations', [
                        'tutor_id'    => $tutorId,
                        'type'        => 'credit',
                        'amount'      => $netTutor,
                        'description' => "Pendapatan bersih kelas (Booking #{$kodeBook})",
                    ]);
                }
            }

            $pesan = ($okPay && $okBook)
                ? 'Pembayaran berhasil diverifikasi, status kelas menjadi Diterima, dan saldo tutor diperbarui.'
                : 'Gagal memverifikasi pembayaran.';
            $tipe  = ($okPay && $okBook) ? 'success' : 'danger';
        } else {
            $okPay  = $db->save('payments', ['status' => 'rejected'], ['id' => $paymentId]);
            $okBook = $db->save('bookings', ['status' => 'rejected'], ['id' => $bookingId]);
            $pesan  = ($okPay && $okBook)
                ? 'Pembayaran ditolak dan status kelas diubah menjadi Ditolak.'
                : 'Gagal menolak pembayaran.';
            $tipe   = ($okPay && $okBook) ? 'warning' : 'danger';
        }
    }
}

$filterStatus = strtolower(trim($_GET['status'] ?? 'pending'));
if (!in_array($filterStatus, ['pending', 'verified', 'rejected', 'semua'], true)) {
    $filterStatus = 'pending';
}
$kataKunci = trim($_GET['q'] ?? '');

$jmlPending  = 0;
$jmlVerified = 0;
$jmlRejected = 0;
$daftarBayar = [];

try {
    $jmlPending  = (int) ($db->sql("SELECT COUNT(*) AS total FROM payments WHERE status = 'pending'")[0]['total'] ?? 0);
    $jmlVerified = (int) ($db->sql("SELECT COUNT(*) AS total FROM payments WHERE status = 'verified'")[0]['total'] ?? 0);
    $jmlRejected = (int) ($db->sql("SELECT COUNT(*) AS total FROM payments WHERE status = 'rejected'")[0]['total'] ?? 0);

    $sql = "
        SELECT
            p.id AS payment_id,
            p.booking_id,
            p.total_amount,
            p.platform_fee,
            p.tutor_net_income,
            p.payment_proof,
            p.status AS payment_status,
            b.booking_code,
            b.subject_topic,
            b.status AS booking_status,
            m.full_name AS nama_mahasiswa,
            m.nim AS nim_mahasiswa,
            t.full_name AS nama_tutor,
            s.session_date,
            s.start_time,
            s.end_time
        FROM payments p
        LEFT JOIN bookings b ON p.booking_id = b.id
        LEFT JOIN users m ON b.student_id = m.id
        LEFT JOIN users t ON b.tutor_id = t.id
        LEFT JOIN tutor_schedules s ON b.schedule_id = s.id
        WHERE 1=1
    ";

    if ($filterStatus !== 'semua') {
        $safeSt = addslashes($filterStatus);
        $sql .= " AND p.status = '{$safeSt}'";
    }

    if ($kataKunci !== '') {
        $safeQ = addslashes($kataKunci);
        $sql .= " AND (b.booking_code LIKE '%{$safeQ}%' OR m.full_name LIKE '%{$safeQ}%' OR m.nim LIKE '%{$safeQ}%' OR b.subject_topic LIKE '%{$safeQ}%')";
    }

    $sql .= " ORDER BY p.id DESC";
    $daftarBayar = $db->sql($sql);
} catch (Exception $e) {
    $daftarBayar = [];
}
?>

<div class="app-content-header">
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-6"><h3 class="mb-0">Verifikasi Pembayaran</h3></div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-end">
          <li class="breadcrumb-item"><a href="./?page=dashboard">Home</a></li>
          <li class="breadcrumb-item active">Verifikasi Pembayaran</li>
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

    <!-- statistik pmbayaran -->
    <div class="row g-3 mb-3">
      <div class="col-md-4">
        <div class="small-box text-bg-warning shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $jmlPending; ?></h3>
            <p>Menunggu Verifikasi</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-hourglass-split"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-success shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $jmlVerified; ?></h3>
            <p>Pembayaran Terverifikasi</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-check-circle-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="small-box text-bg-danger shadow-sm rounded-3 mb-0">
          <div class="inner">
            <h3><?= $jmlRejected; ?></h3>
            <p>Pembayaran Ditolak</p>
          </div>
          <div class="small-box-icon"><i class="bi bi-x-circle-fill"></i></div>
        </div>
      </div>
    </div>

    <!-- filter & pencarian -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form method="get" action="./" class="row g-2 align-items-end">
          <input type="hidden" name="page" value="verifikasi_pembayaran">
          <div class="col-md-4">
            <label for="status" class="form-label">Status Pembayaran</label>
            <select name="status" id="status" class="form-select">
              <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
              <option value="verified" <?= $filterStatus === 'verified' ? 'selected' : ''; ?>>Terverifikasi</option>
              <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
              <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : ''; ?>>Semua Pembayaran</option>
            </select>
          </div>
          <div class="col-md-5">
            <label for="q" class="form-label">Cari Kode / Mahasiswa / NIM / Kelas</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Contoh: BK-, nama mahasiswa, atau NIM..." value="<?= htmlspecialchars($kataKunci); ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Filter</button>
            <a href="./?page=verifikasi_pembayaran" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- tabel verifikasi pembayaran -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3">
        <h5 class="card-title fw-bold mb-0">Daftar Bukti Pembayaran Kelas</h5>
      </div>
      <div class="card-body">
        <?php if (empty($daftarBayar)): ?>
          <div class="text-center py-4 text-muted">Tidak ada data pembayaran sesuai filter.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>Kode & Kelas</th>
                  <th>Mahasiswa</th>
                  <th>Jadwal & Tarif</th>
                  <th style="width: 130px;">Bukti TF</th>
                  <th style="width: 140px;">Status</th>
                  <th style="width: 170px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarBayar as $no => $row): ?>
                  <?php
                    $stBayar = strtolower((string) ($row['payment_status'] ?? 'pending'));
                    if ($stBayar === 'verified') {
                        $badgeBayar = 'success';
                        $labelBayar = 'Terverifikasi';
                    } elseif ($stBayar === 'rejected') {
                        $badgeBayar = 'danger';
                        $labelBayar = 'Ditolak';
                    } else {
                        $badgeBayar = 'warning';
                        $labelBayar = 'Menunggu Cek';
                    }

                    $pathBukti = !empty($row['payment_proof'])
                        ? '../assets/img/payments/' . basename($row['payment_proof'])
                        : '';

                    $tglJadwal = !empty($row['session_date']) ? date('d M Y', strtotime($row['session_date'])) : '-';
                    $jamJadwal = (!empty($row['start_time']) && !empty($row['end_time']))
                        ? substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5) . ' WIB'
                        : '-';

                    $judulModal = ($row['booking_code'] ?? '-') . ' - ' . ($row['nama_mahasiswa'] ?? 'Mahasiswa');
                  ?>
                  <tr>
                    <td><?= $no + 1; ?></td>
                    <td>
                      <code><?= htmlspecialchars($row['booking_code'] ?? '-'); ?></code>
                      <div class="fw-semibold mt-1"><?= htmlspecialchars($row['subject_topic'] ?? '-'); ?></div>
                      <div class="small text-muted">Tutor: <?= htmlspecialchars($row['nama_tutor'] ?? '-'); ?></div>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= htmlspecialchars($row['nama_mahasiswa'] ?? '-'); ?></div>
                      <div class="small text-muted"><?= htmlspecialchars($row['nim_mahasiswa'] ?? '-'); ?></div>
                    </td>
                    <td>
                      <div class="small"><?= htmlspecialchars($tglJadwal); ?> (<?= htmlspecialchars($jamJadwal); ?>)</div>
                      <div class="fw-bold text-success mt-1">
                        Rp <?= number_format((float) ($row['total_amount'] ?? 0), 0, ',', '.'); ?>
                      </div>
                    </td>
                    <td class="text-center">
                      <?php if ($pathBukti !== '' && file_exists($pathBukti)): ?>
                        <button
                          type="button"
                          class="btn btn-link p-0 border-0 btn-lihat-bukti"
                          data-bs-toggle="modal"
                          data-bs-target="#modalBuktiTf"
                          data-img="<?= htmlspecialchars($pathBukti); ?>"
                          data-judul="<?= htmlspecialchars($judulModal); ?>"
                          title="Lihat Bukti Transfer"
                        >
                          <img
                            src="<?= htmlspecialchars($pathBukti); ?>"
                            alt="Bukti Transfer"
                            class="img-thumbnail"
                            style="width: 72px; height: 72px; object-fit: cover;"
                          >
                        </button>
                      <?php else: ?>
                        <span class="text-muted small">Tidak ada file</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <span class="badge text-bg-<?= $badgeBayar; ?>"><?= htmlspecialchars($labelBayar); ?></span>
                    </td>
                    <td class="text-center">
                      <?php if ($stBayar === 'pending'): ?>
                        <form method="post" class="d-flex gap-1 justify-content-center">
                          <input type="hidden" name="payment_id" value="<?= (int) $row['payment_id']; ?>">
                          <input type="hidden" name="booking_id" value="<?= (int) $row['booking_id']; ?>">
                          <input type="hidden" name="keputusan" value="">
                          <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.keputusan.value='terima'" class="btn btn-sm btn-success">
                            Terima
                          </button>
                          <button type="submit" name="aksi_verifikasi" value="1" onclick="if(confirm('Tolak pembayaran ini?')){ this.form.keputusan.value='tolak'; } else { return false; }" class="btn btn-sm btn-outline-danger">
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
  </div>
</div>

<!-- modal preview bukti tf di page yg sm -->
<div class="modal fade" id="modalBuktiTf" tabindex="-1" aria-labelledby="modalBuktiTfLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="modalBuktiTfLabel">Bukti Transfer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-center bg-light">
        <img id="imgPreviewBukti" src="" alt="Preview Bukti Transfer" class="img-fluid rounded shadow-sm" style="max-height: 70vh; object-fit: contain;">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('modalBuktiTf');
  var imgEl = document.getElementById('imgPreviewBukti');
  var titleEl = document.getElementById('modalBuktiTfLabel');

  if (modalEl && imgEl && titleEl) {
    modalEl.addEventListener('show.bs.modal', function (event) {
      var trigger = event.relatedTarget;
      if (!trigger) return;
      imgEl.src = trigger.getAttribute('data-img') || '';
      titleEl.textContent = 'Bukti Transfer - ' + (trigger.getAttribute('data-judul') || '');
    });
  }
});
</script>