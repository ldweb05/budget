START TRANSACTION;

-- Recupero password: topic ntfy.sh personale dell'utente per ricevere una
-- password temporanea generata automaticamente da "Password dimenticata?";
-- deve_cambiare_password forza il cambio password al primo accesso dopo un reset.
ALTER TABLE utenti
    ADD COLUMN IF NOT EXISTS ntfy_topic VARCHAR(255) NULL AFTER ruolo,
    ADD COLUMN IF NOT EXISTS deve_cambiare_password TINYINT(1) NOT NULL DEFAULT 0 AFTER ntfy_topic;

COMMIT;
