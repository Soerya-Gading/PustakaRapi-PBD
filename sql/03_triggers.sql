-- Catat stok masuk ke kartu stok saat detail penerimaan ditambah
DROP TRIGGER IF EXISTS trg_penerimaan_stok_masuk;
DELIMITER $$
CREATE TRIGGER trg_penerimaan_stok_masuk AFTER INSERT ON detail_penerimaan FOR EACH ROW
BEGIN
 DECLARE v_stok INT DEFAULT 0;
 SELECT COALESCE(stock,0) INTO v_stok FROM kartu_stok WHERE idbarang=NEW.barang_idbarang ORDER BY idkartu_stok DESC LIMIT 1;
 INSERT INTO kartu_stok(jenis_transaksi,masuk,keluar,stock,created_at,idtransaksi,idbarang) VALUES('M',NEW.jumlah_terima,0,v_stok+NEW.jumlah_terima,NOW(),NEW.idpenerimaan,NEW.barang_idbarang);
END$$
DELIMITER ;

-- Ubah status penerimaan menjadi selesai saat detail penerimaan masuk
DROP TRIGGER IF EXISTS trg_penerimaan_update_status;
DELIMITER $$
CREATE TRIGGER trg_penerimaan_update_status AFTER INSERT ON detail_penerimaan FOR EACH ROW
BEGIN
 UPDATE penerimaan SET status='S' WHERE idpenerimaan=NEW.idpenerimaan;
END$$
DELIMITER ;

-- Catat stok keluar ke kartu stok saat detail penjualan ditambah
DROP TRIGGER IF EXISTS trg_penjualan_stok_keluar;
DELIMITER $$
CREATE TRIGGER trg_penjualan_stok_keluar AFTER INSERT ON detail_penjualan FOR EACH ROW
BEGIN
 DECLARE v_stok INT DEFAULT 0;
 SELECT COALESCE(stock,0) INTO v_stok FROM kartu_stok WHERE idbarang=NEW.idbarang ORDER BY idkartu_stok DESC LIMIT 1;
 INSERT INTO kartu_stok(jenis_transaksi,masuk,keluar,stock,created_at,idtransaksi,idbarang) VALUES('K',0,NEW.jumlah,v_stok-NEW.jumlah,NOW(),NEW.penjualan_idpenjualan,NEW.idbarang);
END$$
DELIMITER ;

-- Hitung ulang subtotal, PPN, dan total nilai pada header penjualan
DROP TRIGGER IF EXISTS trg_penjualan_update_total;
DELIMITER $$
CREATE TRIGGER trg_penjualan_update_total AFTER INSERT ON detail_penjualan FOR EACH ROW
BEGIN
 DECLARE v_subtotal BIGINT DEFAULT 0;
 SELECT COALESCE(SUM(subtotal),0) INTO v_subtotal FROM detail_penjualan WHERE penjualan_idpenjualan=NEW.penjualan_idpenjualan;
 UPDATE penjualan SET subtotal_nilai=v_subtotal,ppn=fn_hitung_total_transaksi(v_subtotal,11)-v_subtotal,total_nilai=fn_hitung_total_transaksi(v_subtotal,11) WHERE idpenjualan=NEW.penjualan_idpenjualan;
END$$
DELIMITER ;