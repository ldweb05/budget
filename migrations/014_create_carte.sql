START TRANSACTION;

-- Carte prepagate/ricaricabili dell'utente, tracciate solo a fini informativi:
-- non partecipano in alcun modo al calcolo del budget giornaliero/mensile.
CREATE TABLE IF NOT EXISTS carte (
    id INT(11) NOT NULL AUTO_INCREMENT,
    utente_id INT(11) NOT NULL,
    nome VARCHAR(100) NOT NULL,
    creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_carte_utente (utente_id),
    CONSTRAINT fk_carte_utente
        FOREIGN KEY (utente_id) REFERENCES utenti(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Ricariche di una carta: il saldo attuale di una carta è sempre calcolato
-- al volo come somma delle ricariche meno somma delle spese collegate
-- (tabella spese_variabili, colonna carta_id), senza un totale memorizzato
-- da tenere sincronizzato.
CREATE TABLE IF NOT EXISTS ricariche_carte (
    id INT(11) NOT NULL AUTO_INCREMENT,
    carta_id INT(11) NOT NULL,
    importo DECIMAL(10,2) NOT NULL,
    data_ricarica DATE NOT NULL,
    descrizione VARCHAR(255) NULL DEFAULT NULL,
    creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ricariche_carte_carta (carta_id),
    KEY idx_ricariche_carte_data (data_ricarica),
    CONSTRAINT fk_ricariche_carte_carta
        FOREIGN KEY (carta_id) REFERENCES carte(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Collegamento facoltativo di una spesa variabile a una carta: NULL di default,
-- quindi il comportamento esistente non cambia finche' non viene scelta una carta.
ALTER TABLE spese_variabili
    ADD COLUMN carta_id INT(11) NULL DEFAULT NULL AFTER importo,
    ADD KEY idx_spese_variabili_carta (carta_id),
    ADD CONSTRAINT fk_spese_variabili_carta
        FOREIGN KEY (carta_id) REFERENCES carte(id)
        ON DELETE SET NULL;

COMMIT;
