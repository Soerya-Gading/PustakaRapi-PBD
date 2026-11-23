DROP PROCEDURE IF EXISTS sp_simpan_penjualan;
DROP PROCEDURE IF EXISTS sp_terima_pengadaan;

-- Buat header transaksi pengadaan (PO) baru
DROP PROCEDURE IF EXISTS sp_buat_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_buat_pengadaan(IN p_vendor INT,IN p_user INT,OUT p_id BIGINT)
BEGIN SET p_id=NULL; IF EXISTS(SELECT 1 FROM vendor WHERE idvendor=p_vendor AND status='A') AND EXISTS(SELECT 1 FROM `user` WHERE iduser=p_user) THEN INSERT INTO pengadaan(`timestamp`,user_iduser,status,vendor_idvendor,subtotal_nilai,ppn,total_nilai) VALUES(NOW(),p_user,'P',p_vendor,0,0,0); SET p_id=LAST_INSERT_ID(); END IF; END$$
DELIMITER ;

-- Tambah item buku ke detail pengadaan dan hitung ulang total PO
DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_pengadaan(IN p_po BIGINT,IN p_barang INT,IN p_jumlah INT)
BEGIN DECLARE v_harga BIGINT; IF p_jumlah>0 AND EXISTS(SELECT 1 FROM pengadaan WHERE idpengadaan=p_po AND status='P') THEN SELECT harga INTO v_harga FROM barang WHERE idbarang=p_barang AND status=1; IF v_harga IS NOT NULL THEN INSERT INTO detail_pengadaan(harga_satuan,jumlah,sub_total,idbarang,idpengadaan) VALUES(v_harga,p_jumlah,fn_hitung_subtotal(p_jumlah,v_harga),p_barang,p_po); UPDATE pengadaan SET subtotal_nilai=(SELECT COALESCE(SUM(sub_total),0) FROM detail_pengadaan WHERE idpengadaan=p_po),ppn=fn_hitung_total_transaksi(subtotal_nilai,11)-subtotal_nilai,total_nilai=fn_hitung_total_transaksi(subtotal_nilai,11) WHERE idpengadaan=p_po; END IF; END IF; END$$
DELIMITER ;

-- Buat header transaksi penerimaan barang dari PO
DROP PROCEDURE IF EXISTS sp_buat_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_buat_penerimaan(IN p_po BIGINT,IN p_user INT,OUT p_id BIGINT)
BEGIN SET p_id=NULL; IF EXISTS(SELECT 1 FROM pengadaan WHERE idpengadaan=p_po) AND EXISTS(SELECT 1 FROM `user` WHERE iduser=p_user) THEN INSERT INTO penerimaan(created_at,status,idpengadaan,iduser) VALUES(NOW(),'P',p_po,p_user); SET p_id=LAST_INSERT_ID(); END IF; END$$
DELIMITER ;

-- Tambah item penerimaan barang, perbarui harga, dan cek kelengkapan PO
DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penerimaan(IN p_rec BIGINT,IN p_barang INT,IN p_qty INT,IN p_harga BIGINT)
BEGIN DECLARE v_po BIGINT; DECLARE v_pesan BIGINT; DECLARE v_diterima BIGINT; DECLARE v_harga BIGINT; SELECT idpengadaan INTO v_po FROM penerimaan WHERE idpenerimaan=p_rec; SELECT SUM(jumlah),MAX(harga_satuan) INTO v_pesan,v_harga FROM detail_pengadaan WHERE idpengadaan=v_po AND idbarang=p_barang; SELECT COALESCE(SUM(dp.jumlah_terima),0) INTO v_diterima FROM detail_penerimaan dp JOIN penerimaan pr ON pr.idpenerimaan=dp.idpenerimaan WHERE pr.idpengadaan=v_po AND dp.barang_idbarang=p_barang; IF v_pesan IS NOT NULL AND p_qty>0 AND p_qty<=v_pesan-v_diterima THEN SET v_harga=COALESCE(p_harga,v_harga); INSERT INTO detail_penerimaan(idpenerimaan,barang_idbarang,jumlah_terima,harga_satuan_terima,sub_total_terima) VALUES(p_rec,p_barang,p_qty,v_harga,fn_hitung_subtotal(p_qty,v_harga)); UPDATE barang SET harga=v_harga WHERE idbarang=p_barang; UPDATE pengadaan SET status=IF((SELECT COUNT(*) FROM detail_pengadaan d WHERE d.idpengadaan=v_po AND d.jumlah>(SELECT COALESCE(SUM(x.jumlah_terima),0) FROM detail_penerimaan x JOIN penerimaan y ON y.idpenerimaan=x.idpenerimaan WHERE y.idpengadaan=v_po AND x.barang_idbarang=d.idbarang))=0,'S','P') WHERE idpengadaan=v_po; END IF; END$$
DELIMITER ;

-- Buat header transaksi penjualan kasir dengan margin aktif
DROP PROCEDURE IF EXISTS sp_buat_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_buat_penjualan(IN p_user INT,OUT p_id INT)
BEGIN DECLARE v_margin INT; SET p_id=NULL; SELECT idmargin_penjualan INTO v_margin FROM margin_penjualan WHERE status=1 ORDER BY idmargin_penjualan LIMIT 1; IF v_margin IS NOT NULL AND EXISTS(SELECT 1 FROM `user` WHERE iduser=p_user) THEN INSERT INTO penjualan(created_at,subtotal_nilai,ppn,total_nilai,iduser,idmargin_penjualan) VALUES(NOW(),0,0,0,p_user,v_margin); SET p_id=LAST_INSERT_ID(); END IF; END$$
DELIMITER ;

-- Tambah item buku ke detail penjualan jika stok mencukupi
DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penjualan(IN p_sale INT,IN p_barang INT,IN p_qty INT)
BEGIN DECLARE v_harga BIGINT; DECLARE v_margin DECIMAL(5,2); SELECT m.persen INTO v_margin FROM penjualan p JOIN margin_penjualan m ON m.idmargin_penjualan=p.idmargin_penjualan WHERE p.idpenjualan=p_sale; SELECT fn_hitung_harga_jual(b.harga,v_margin) INTO v_harga FROM barang b WHERE b.idbarang=p_barang AND b.status=1 AND fn_hitung_stok(p_barang)>=p_qty; IF v_harga IS NOT NULL AND p_qty>0 THEN INSERT INTO detail_penjualan(harga_satuan,jumlah,subtotal,penjualan_idpenjualan,idbarang) VALUES(v_harga,p_qty,fn_hitung_subtotal(p_qty,v_harga),p_sale,p_barang); END IF; END$$
DELIMITER ;

-- Aktifkan satu margin penjualan dan nonaktifkan margin lainnya
DROP PROCEDURE IF EXISTS sp_aktifkan_margin;
DELIMITER $$
CREATE PROCEDURE sp_aktifkan_margin(IN p_margin INT)
BEGIN UPDATE margin_penjualan SET status=0; UPDATE margin_penjualan SET status=1 WHERE idmargin_penjualan=p_margin; END$$
DELIMITER ;