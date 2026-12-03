-- Upgrade for existing games: one row per PayPal transaction id.
-- Run once from the staff upgrader (sql name: ipn_txn_unique).
-- Fresh installs already have these keys in sql/mccodes.sql.
--
-- The IPN handlers record a transaction before crediting it. With these keys only
-- one request can record a given txn_id, so a repeated or simultaneous
-- notification is never credited twice.
-- If either statement fails with "Duplicate entry", the table already holds the
-- same txn_id twice: remove the extra row(s) and run this again.

ALTER TABLE `dps_accepted` ADD UNIQUE KEY `dpTXN` (`dpTXN`(64));

ALTER TABLE `willps_accepted` ADD UNIQUE KEY `dpTXN` (`dpTXN`(64));
