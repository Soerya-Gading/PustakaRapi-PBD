<?php
declare(strict_types=1);

auth_require_page('pengadaan');

$canManage = auth_can_manage('pengadaan');

$daftarPengadaan = $pdo->query('SELECT * FROM v_pengadaan ORDER BY idpengadaan DESC')->fetchAll();

$detailByPengadaan = [];
$stmtDetail = $pdo->query('SELECT * FROM v_detail_pengadaan ORDER BY iddetail_pengadaan ASC');
foreach ($stmtDetail->fetchAll() as $d) {
    $detailByPengadaan[(int)$d['idpengadaan']][] = $d;
}

$daftarVendor = $pdo->query('SELECT idvendor, nama_vendor FROM vendor WHERE status = "A" ORDER BY nama_vendor ASC')->fetchAll();
$daftarBuku = $pdo->query('SELECT id_buku AS idbarang, judul_buku AS nama, harga_jual AS harga FROM v_daftar_buku WHERE kode_status = 1 ORDER BY judul_buku ASC')->fetchAll();

$statusTrxMap = [
    'S' => ['Selesai', 'badge-success'],
    'P' => ['Proses', 'badge-warning'],
    'B' => ['Batal', 'badge-danger'],
];

include dirname(__DIR__) . '/includes/layout-header.php';
?>

<div class="card">
    <div class="card-header">
        <div class="card-title-group">
            <h2>Pengadaan Buku (Purchase Order)</h2>
            <p class="card-subtitle">
                Alur pengadaan pasokan buku dari vendor penerbit sebelum barang diterima di gudang.
            </p>
        </div>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-primary" data-open-modal="modal-pengadaan-baru">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Buat Pengadaan Baru
            </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 80px;">No. PO</th>
                    <th>Tanggal Pengadaan</th>
                    <th>Vendor Penerbit</th>
                    <th>Diajukan Oleh</th>
                    <th>Total Item</th>
                    <th style="text-align:right;">Total Nilai (Inc. PPN)</th>
                    <th style="width: 120px;">Status</th>
                    <th style="width: 100px; text-align:right;">Rincian</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPengadaan)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <h3>Belum Ada Transaksi Pengadaan</h3>
                                <p>Silakan buat pesanan pengadaan baru kepada vendor atau penerbit.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPengadaan as $po): ?>
                        <?php
                        $stKode = strtoupper(trim((string)$po['status']));
                        $stInfo = $statusTrxMap[$stKode] ?? [$stKode, 'badge-muted'];
                        ?>
                        <tr>
                            <td class="mono" style="font-weight:700; color:var(--text-subtle);">#PO-<?= (int)$po['idpengadaan'] ?></td>
                            <td style="font-size:0.86rem;"><?= !empty($po['timestamp']) ? date('d M Y, H:i', strtotime((string)$po['timestamp'])) : '—' ?></td>
                            <td style="font-weight:600; color:var(--text-main);"><?= htmlspecialchars((string)($po['nama_vendor'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($po['username'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge badge-muted"><?= (int)$po['item_count'] ?> Judul Buku</span>
                            </td>
                            <td class="mono" style="text-align:right; font-weight:700; color:var(--text-main);">
                                Rp <?= number_format((float)$po['total_nilai'], 0, ',', '.') ?>
                            </td>
                            <td><span class="badge <?= $stInfo[1] ?>"><?= htmlspecialchars($stInfo[0], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td style="text-align:right;">
                                <button type="button" class="btn btn-secondary btn-sm" data-open-modal="modal-po-detail-<?= (int)$po['idpengadaan'] ?>">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($daftarPengadaan as $po): ?>
    <?php
    $poItems = $detailByPengadaan[(int)$po['idpengadaan']] ?? [];
    $stKode = strtoupper(trim((string)$po['status']));
    $stInfo = $statusTrxMap[$stKode] ?? [$stKode, 'badge-muted'];
    ?>
    <div class="modal-backdrop" id="modal-po-detail-<?= (int)$po['idpengadaan'] ?>" role="dialog" aria-modal="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-header">
                <div>
                    <span class="micro-label">Purchase Order</span>
                    <h3 class="modal-title">Rincian Pengadaan #PO-<?= (int)$po['idpengadaan'] ?></h3>
                </div>
                <button type="button" class="btn-ghost" data-close-modal style="min-height:auto; padding:4px;" aria-label="Tutup">×</button>
            </div>
            <div class="modal-body">
                <div style="display:flex; justify-content:space-between; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid var(--border-light); font-size:0.88rem;">
                    <div>
                        <strong>Vendor:</strong> <?= htmlspecialchars((string)($po['nama_vendor'] ?? '—'), ENT_QUOTES, 'UTF-8') ?><br>
                        <strong>Pembuat:</strong> <?= htmlspecialchars((string)($po['username'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div style="text-align:right;">
                        <strong>Tanggal:</strong> <?= !empty($po['timestamp']) ? date('d M Y, H:i', strtotime((string)$po['timestamp'])) : '—' ?><br>
                        <strong>Status:</strong> <span class="badge <?= $stInfo[1] ?>"><?= htmlspecialchars($stInfo[0], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul Buku</th>
                                <th style="width:100px; text-align:center;">Jumlah</th>
                                <th style="width:140px; text-align:right;">Harga Satuan</th>
                                <th style="width:150px; text-align:right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($poItems as $item): ?>
                                <tr>
                                    <td style="font-weight:600;"><?= htmlspecialchars((string)($item['judul_buku'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="mono" style="text-align:center;"><?= (int)$item['jumlah'] ?> <?= htmlspecialchars((string)($item['nama_satuan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="mono" style="text-align:right;">Rp <?= number_format((float)$item['harga_satuan'], 0, ',', '.') ?></td>
                                    <td class="mono" style="text-align:right; font-weight:600;">Rp <?= number_format((float)$item['sub_total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                    <div style="min-width:240px; font-size:0.9rem;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                            <span style="color:var(--text-muted);">Subtotal:</span>
                            <span class="mono">Rp <?= number_format((float)$po['subtotal_nilai'], 0, ',', '.') ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                            <span style="color:var(--text-muted);">PPN (11%):</span>
                            <span class="mono">Rp <?= number_format((float)$po['ppn'], 0, ',', '.') ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px dashed var(--border-light); font-weight:700; font-size:1.05rem;">
                            <span>Total Pengadaan:</span>
                            <span class="mono" style="color:var(--accent-primary);">Rp <?= number_format((float)$po['total_nilai'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($canManage): ?>
<div class="modal-backdrop" id="modal-pengadaan-baru" role="dialog" aria-modal="true" aria-labelledby="modal-pengadaan-title">
    <div class="modal-dialog modal-lg">
        <form method="post" action="?action=pengadaan_simpan" id="form-pengadaan">
            <?= csrf_field() ?>

            <div class="modal-header">
                <div>
                    <span class="micro-label">Form Transaksi</span>
                    <h3 class="modal-title" id="modal-pengadaan-title">Buat Pengadaan Buku Baru</h3>
                </div>
                <button type="button" class="btn-ghost" data-close-modal style="min-height:auto; padding:4px;" aria-label="Tutup">×</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="po_vendor">Pilih Vendor / Penerbit <span class="req">*</span></label>
                    <select name="idvendor" id="po_vendor" class="form-control" required>
                        <option value="">-- Pilih Vendor Penerbit --</option>
                        <?php foreach ($daftarVendor as $v): ?>
                            <option value="<?= (int)$v['idvendor'] ?>"><?= htmlspecialchars((string)$v['nama_vendor'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-top:24px; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between;">
                    <label class="micro-label" style="margin:0;">Daftar Buku Yang Dipesan</label>
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-tambah-baris-po">
                        + Tambah Baris Buku
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="data-table" id="tabel-item-po">
                        <thead>
                            <tr>
                                <th>Buku</th>
                                <th style="width:120px;">Jumlah</th>
                                <th style="width:160px;">Harga Satuan (Rp)</th>
                                <th style="width:150px; text-align:right;">Subtotal</th>
                                <th style="width:50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="baris-item-po-wrap">
                            <tr class="po-item-row">
                                <td>
                                    <select name="items[0][idbarang]" class="form-control item-select-buku" required>
                                        <option value="" data-harga="0">-- Pilih Buku --</option>
                                        <?php foreach ($daftarBuku as $b): ?>
                                            <option value="<?= (int)$b['idbarang'] ?>" data-harga="<?= (int)$b['harga'] ?>">
                                                <?= htmlspecialchars((string)$b['nama'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="items[0][jumlah]" class="form-control mono item-qty" min="1" value="1" required>
                                </td>
                                <td>
                                    <input type="number" class="form-control mono item-harga" value="0" readonly>
                                </td>
                                <td class="mono item-subtotal" style="text-align:right; font-weight:600;">
                                    Rp 0
                                </td>
                                <td style="text-align:center;">
                                    <button type="button" class="btn-ghost btn-hapus-baris-po" style="color:var(--danger); padding:4px;" title="Hapus baris">×</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                    <div style="min-width:260px; font-size:0.9rem;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                            <span style="color:var(--text-muted);">Subtotal:</span>
                            <span class="mono" id="label-po-subtotal">Rp 0</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                            <span style="color:var(--text-muted);">PPN (11%):</span>
                            <span class="mono" id="label-po-ppn">Rp 0</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; padding-top:8px; border-top:1px dashed var(--border-light); font-weight:700; font-size:1.1rem;">
                            <span>Total Pesanan:</span>
                            <span class="mono" style="color:var(--accent-primary);" id="label-po-total">Rp 0</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Transaksi Pengadaan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let rowIndex = 1;
    const wrap = document.getElementById('baris-item-po-wrap');
    const btnTambah = document.getElementById('btn-tambah-baris-po');

    function sinkronHargaRow(row) {
        const select = row.querySelector('.item-select-buku');
        const selectedOpt = select.options[select.selectedIndex];
        const harga = parseInt((selectedOpt && selectedOpt.dataset.harga) ? selectedOpt.dataset.harga : '0', 10);
        row.querySelector('.item-harga').value = harga;
    }

    function hitungSemua() {
        let subtotal = 0;
        document.querySelectorAll('.po-item-row').forEach(row => {
            sinkronHargaRow(row);
            const qty = parseInt(row.querySelector('.item-qty').value || 0, 10);
            const harga = parseInt(row.querySelector('.item-harga').value || 0, 10);
            const sub = qty * harga;
            row.querySelector('.item-subtotal').textContent = 'Rp ' + sub.toLocaleString('id-ID');
            subtotal += sub;
        });
        const ppn = Math.round(subtotal * 0.11);
        const total = subtotal + ppn;

        document.getElementById('label-po-subtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('label-po-ppn').textContent = 'Rp ' + ppn.toLocaleString('id-ID');
        document.getElementById('label-po-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    if (btnTambah && wrap) {
        btnTambah.addEventListener('click', () => {
            const template = wrap.querySelector('.po-item-row');
            if (!template) return;
            const newRow = template.cloneNode(true);
            newRow.querySelector('.item-select-buku').name = `items[${rowIndex}][idbarang]`;
            newRow.querySelector('.item-select-buku').value = '';
            newRow.querySelector('.item-qty').name = `items[${rowIndex}][jumlah]`;
            newRow.querySelector('.item-qty').value = '1';
            newRow.querySelector('.item-harga').value = '0';
            newRow.querySelector('.item-subtotal').textContent = 'Rp 0';
            wrap.appendChild(newRow);
            rowIndex++;
            pasangListener(newRow);
            hitungSemua();
        });
    }

    function pasangListener(row) {
        row.querySelectorAll('input, select').forEach(el => {
            el.addEventListener('input', hitungSemua);
            el.addEventListener('change', hitungSemua);
        });
        row.querySelector('.btn-hapus-baris-po').addEventListener('click', () => {
            if (document.querySelectorAll('.po-item-row').length > 1) {
                row.remove();
                hitungSemua();
            } else {
                alert('Minimal satu baris buku harus ada.');
            }
        });
    }

    document.querySelectorAll('.po-item-row').forEach(row => pasangListener(row));
    hitungSemua();
});
</script>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/layout-footer.php'; ?>