-- Hitung subtotal (jumlah x harga satuan)
DROP FUNCTION IF EXISTS fn_hitung_subtotal;
DELIMITER $$
CREATE FUNCTION fn_hitung_subtotal(p_jumlah INT,p_harga BIGINT)
RETURNS BIGINT DETERMINISTIC NO SQL
BEGIN RETURN p_jumlah*p_harga; END$$
DELIMITER ;

-- Hitung harga jual setelah ditambah persentase margin
DROP FUNCTION IF EXISTS fn_hitung_harga_jual;
DELIMITER $$
CREATE FUNCTION fn_hitung_harga_jual(p_harga BIGINT,p_margin DECIMAL(5,2))
RETURNS BIGINT DETERMINISTIC NO SQL
BEGIN RETURN p_harga+ROUND(p_harga*p_margin/100,0); END$$
DELIMITER ;

-- Hitung total nilai transaksi setelah ditambah PPN
DROP FUNCTION IF EXISTS fn_hitung_total_transaksi;
DELIMITER $$
CREATE FUNCTION fn_hitung_total_transaksi(p_subtotal BIGINT,p_ppn_persen DECIMAL(5,2))
RETURNS BIGINT DETERMINISTIC NO SQL
BEGIN RETURN p_subtotal+ROUND(p_subtotal*p_ppn_persen/100,0); END$$
DELIMITER ;

-- Hitung sisa stok fisik buku dari kartu stok
DROP FUNCTION IF EXISTS fn_hitung_stok;
DELIMITER $$
CREATE FUNCTION fn_hitung_stok(p_idbarang INT)
RETURNS BIGINT NOT DETERMINISTIC READS SQL DATA
BEGIN RETURN COALESCE((SELECT SUM(COALESCE(masuk,0)-COALESCE(keluar,0)) FROM kartu_stok WHERE idbarang=p_idbarang),0); END$$
DELIMITER ;