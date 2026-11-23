-- Katalog master buku beserta nama satuan dan status aktif
CREATE OR REPLACE VIEW v_daftar_buku AS
SELECT
    b.idbarang AS id_buku,
    b.nama AS judul_buku,
    b.jenis AS kode_jenis,
    s.nama_satuan,
    b.harga AS harga_jual,
    b.status AS kode_status
FROM barang b
LEFT JOIN satuan s ON s.idsatuan = b.idsatuan;

-- Ringkasan total masuk, keluar, sisa stok fisik, dan status ketersediaan buku
CREATE OR REPLACE VIEW v_ringkasan_stok AS
SELECT
    b.idbarang AS id_buku,
    b.nama AS judul_buku,
    s.nama_satuan,
    COALESCE(k.total_masuk, 0) AS total_masuk,
    COALESCE(k.total_keluar, 0) AS total_keluar,
    COALESCE(k.sisa_stok, 0) AS sisa_stok,
    COALESCE(k.riwayat_count, 0) AS riwayat_count,
    (COALESCE(k.riwayat_count, 0) > 0) AS tercatat,
    CASE
        WHEN COALESCE(k.riwayat_count, 0) = 0 THEN 'Belum tercatat'
        WHEN k.sisa_stok <= 0 THEN 'Habis'
        WHEN k.sisa_stok <= 5 THEN 'Menipis'
        ELSE 'Aman'
    END AS status_stok
FROM barang b
LEFT JOIN satuan s ON s.idsatuan = b.idsatuan
LEFT JOIN (
    SELECT
        idbarang,
        SUM(COALESCE(masuk, 0)) AS total_masuk,
        SUM(COALESCE(keluar, 0)) AS total_keluar,
        SUM(COALESCE(masuk, 0) - COALESCE(keluar, 0)) AS sisa_stok,
        COUNT(*) AS riwayat_count
    FROM kartu_stok
    GROUP BY idbarang
) k ON k.idbarang = b.idbarang;

-- Header transaksi pengadaan (PO) beserta vendor, petugas, dan jumlah item
CREATE OR REPLACE VIEW v_pengadaan AS
SELECT
    p.idpengadaan,
    p.`timestamp`,
    p.user_iduser,
    u.username,
    p.vendor_idvendor,
    v.nama_vendor,
    p.status,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai,
    COUNT(dp.iddetail_pengadaan) AS item_count
FROM pengadaan p
LEFT JOIN vendor v ON p.vendor_idvendor = v.idvendor
LEFT JOIN `user` u ON p.user_iduser = u.iduser
LEFT JOIN detail_pengadaan dp ON p.idpengadaan = dp.idpengadaan
GROUP BY
    p.idpengadaan, p.`timestamp`, p.user_iduser, u.username,
    p.vendor_idvendor, v.nama_vendor, p.status,
    p.subtotal_nilai, p.ppn, p.total_nilai;

-- Rincian item pengadaan beserta jumlah diterima, sisa terima, dan stok saat ini
CREATE OR REPLACE VIEW v_detail_pengadaan AS
SELECT
    dp.iddetail_pengadaan,
    dp.idpengadaan,
    dp.idbarang,
    b.nama AS judul_buku,
    s.nama_satuan,
    dp.jumlah,
    dp.harga_satuan,
    dp.sub_total,
    COALESCE((
        SELECT SUM(dpr.jumlah_terima)
        FROM detail_penerimaan dpr
        JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
        WHERE pr.idpengadaan = dp.idpengadaan
          AND dpr.barang_idbarang = dp.idbarang
    ), 0) AS jumlah_diterima,
    (dp.jumlah - COALESCE((
        SELECT SUM(dpr.jumlah_terima)
        FROM detail_penerimaan dpr
        JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
        WHERE pr.idpengadaan = dp.idpengadaan
          AND dpr.barang_idbarang = dp.idbarang
    ), 0)) AS sisa_terima,
    COALESCE(vs.sisa_stok, 0) AS stok_saat_ini
FROM detail_pengadaan dp
LEFT JOIN barang b ON dp.idbarang = b.idbarang
LEFT JOIN satuan s ON b.idsatuan = s.idsatuan
LEFT JOIN v_ringkasan_stok vs ON vs.id_buku = dp.idbarang;

-- Header transaksi penerimaan barang beserta referensi PO, vendor, dan total qty
CREATE OR REPLACE VIEW v_penerimaan AS
SELECT
    pr.idpenerimaan,
    pr.created_at,
    pr.status,
    pr.idpengadaan,
    pr.iduser,
    u.username,
    v.nama_vendor,
    COALESCE(SUM(dpr.jumlah_terima), 0) AS total_qty
FROM penerimaan pr
LEFT JOIN pengadaan po ON pr.idpengadaan = po.idpengadaan
LEFT JOIN vendor v ON po.vendor_idvendor = v.idvendor
LEFT JOIN `user` u ON pr.iduser = u.iduser
LEFT JOIN detail_penerimaan dpr ON pr.idpenerimaan = dpr.idpenerimaan
GROUP BY
    pr.idpenerimaan, pr.created_at, pr.status,
    pr.idpengadaan, pr.iduser, u.username, v.nama_vendor;

-- Rincian item buku yang diterima pada setiap dokumen penerimaan
CREATE OR REPLACE VIEW v_detail_penerimaan AS
SELECT
    dpr.iddetail_penerimaan,
    dpr.idpenerimaan,
    dpr.barang_idbarang,
    b.nama AS judul_buku,
    s.nama_satuan,
    dpr.jumlah_terima,
    dpr.harga_satuan_terima,
    dpr.sub_total_terima
FROM detail_penerimaan dpr
LEFT JOIN barang b ON dpr.barang_idbarang = b.idbarang
LEFT JOIN satuan s ON b.idsatuan = s.idsatuan;

-- Katalog buku aktif untuk kasir beserta harga jual bermargin dan status stok
CREATE OR REPLACE VIEW v_katalog_kasir AS
SELECT
    b.idbarang,
    b.nama,
    b.harga AS harga_dasar,
    COALESCE(m.persen, 0) AS margin_persen,
    ROUND(b.harga * (1 + COALESCE(m.persen, 0) / 100), 0) AS harga_jual,
    s.nama_satuan,
    COALESCE(vs.sisa_stok, 0) AS stok,
    COALESCE(vs.tercatat, 0) AS tercatat,
    COALESCE(vs.status_stok, 'Belum tercatat') AS status_stok
FROM barang b
LEFT JOIN satuan s ON s.idsatuan = b.idsatuan
LEFT JOIN v_ringkasan_stok vs ON vs.id_buku = b.idbarang
LEFT JOIN (
    SELECT persen
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY idmargin_penjualan ASC
    LIMIT 1
) m ON 1 = 1
WHERE b.status = 1;

-- Ringkasan riwayat transaksi penjualan per struk kasir
CREATE OR REPLACE VIEW v_riwayat_penjualan AS
SELECT
    p.idpenjualan AS id_penjualan,
    p.created_at,
    p.iduser,
    u.username AS kasir,
    p.idmargin_penjualan,
    COALESCE(m.persen, 0) AS margin_persen,
    COALESCE(SUM(dp.jumlah), 0) AS total_item,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai
FROM penjualan p
LEFT JOIN `user` u ON p.iduser = u.iduser
LEFT JOIN margin_penjualan m ON p.idmargin_penjualan = m.idmargin_penjualan
LEFT JOIN detail_penjualan dp ON p.idpenjualan = dp.penjualan_idpenjualan
GROUP BY
    p.idpenjualan, p.created_at, p.iduser, u.username,
    p.idmargin_penjualan, m.persen,
    p.subtotal_nilai, p.ppn, p.total_nilai;

-- Laporan rincian transaksi penjualan per item buku untuk struk dan rekap
CREATE OR REPLACE VIEW v_laporan_penjualan AS
SELECT
    p.idpenjualan AS id_penjualan,
    dp.iddetail_penjualan AS id_detail,
    p.created_at AS tanggal,
    p.iduser AS id_user,
    u.username AS kasir,
    r.nama_role,
    dp.idbarang AS id_buku,
    b.nama AS judul_buku,
    s.nama_satuan,
    dp.jumlah,
    dp.harga_satuan,
    dp.subtotal,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai,
    p.idmargin_penjualan,
    m.persen AS margin_persen
FROM penjualan p
JOIN detail_penjualan dp ON dp.penjualan_idpenjualan = p.idpenjualan
LEFT JOIN barang b ON b.idbarang = dp.idbarang
LEFT JOIN satuan s ON s.idsatuan = b.idsatuan
LEFT JOIN `user` u ON u.iduser = p.iduser
LEFT JOIN role r ON r.idrole = u.idrole
LEFT JOIN margin_penjualan m ON m.idmargin_penjualan = p.idmargin_penjualan;

-- Log mutasi stok masuk dan keluar beserta saldo berjalan
CREATE OR REPLACE VIEW v_kartu_stok AS
SELECT
    ks.idkartu_stok,
    ks.created_at,
    ks.idbarang,
    b.nama AS judul_buku,
    s.nama_satuan,
    ks.jenis_transaksi,
    ks.masuk,
    ks.keluar,
    ks.stock,
    ks.idtransaksi
FROM kartu_stok ks
LEFT JOIN barang b ON ks.idbarang = b.idbarang
LEFT JOIN satuan s ON b.idsatuan = s.idsatuan;

-- Daftar konfigurasi margin penjualan beserta pengubah terakhir dan jumlah transaksi
CREATE OR REPLACE VIEW v_margin_penjualan AS
SELECT
    m.idmargin_penjualan,
    m.created_at,
    m.updated_at,
    m.persen,
    m.status,
    m.iduser,
    u.username,
    COUNT(p.idpenjualan) AS total_transaksi
FROM margin_penjualan m
LEFT JOIN `user` u ON m.iduser = u.iduser
LEFT JOIN penjualan p ON m.idmargin_penjualan = p.idmargin_penjualan
GROUP BY
    m.idmargin_penjualan, m.created_at, m.updated_at,
    m.persen, m.status, m.iduser, u.username;

-- Daftar role beserta jumlah akun pengguna
CREATE OR REPLACE VIEW v_role AS
SELECT
    r.idrole,
    r.nama_role,
    COUNT(u.iduser) AS total_user
FROM role r
LEFT JOIN `user` u ON r.idrole = u.idrole
GROUP BY r.idrole, r.nama_role;

-- Daftar satuan barang beserta jumlah buku terkait
CREATE OR REPLACE VIEW v_satuan AS
SELECT
    s.idsatuan,
    s.nama_satuan,
    s.status,
    COUNT(b.idbarang) AS total_buku
FROM satuan s
LEFT JOIN barang b ON s.idsatuan = b.idsatuan
GROUP BY s.idsatuan, s.nama_satuan, s.status;

-- Daftar akun pengguna beserta nama role
CREATE OR REPLACE VIEW v_user AS
SELECT
    u.iduser,
    u.username,
    u.idrole,
    r.nama_role
FROM `user` u
LEFT JOIN role r ON u.idrole = r.idrole;

-- Daftar vendor penerbit beserta jumlah transaksi pengadaan
CREATE OR REPLACE VIEW v_vendor AS
SELECT
    v.idvendor,
    v.nama_vendor,
    v.badan_hukum,
    v.status,
    COUNT(p.idpengadaan) AS total_pengadaan
FROM vendor v
LEFT JOIN pengadaan p ON v.idvendor = p.vendor_idvendor
GROUP BY v.idvendor, v.nama_vendor, v.badan_hukum, v.status;