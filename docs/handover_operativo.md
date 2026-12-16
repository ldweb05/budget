# Handover Operativo

## Scopo

Questo documento definisce le regole operative da seguire durante lo sviluppo del progetto Budget.

Il rispetto di queste regole è obbligatorio.

Qualsiasi modifica al progetto deve essere eseguita seguendo il workflow descritto in questo documento.

---

# Workflow operativo obbligatorio

Per ogni modifica:

1. aprire un solo file;
2. leggere esclusivamente quel file;
3. individuare solo la modifica necessaria;
4. preparare una patch tramite script Python;
5. non effettuare modifiche manuali;
6. eseguire lo script;
7. verificare sempre:
   - php -l (all'interno del container Docker quando applicabile);
   - eventuali test interessati;
   - git diff --check;
   - git diff;
8. solo dopo verifica positiva preparare il commit;
9. nessun refactoring;
10. nessuna modifica fuori obiettivo.

---

# Formato delle risposte

Ogni risposta deve sempre riportare:

1. Avanzamento percentuale;
2. Obiettivo del passo corrente;
3. Un solo comando, all'interno di un blocco Markdown.

---

# Regole di sviluppo

- Budget deve rispondere alla domanda: "Quanto posso spendere oggi senza compromettere il resto del mese?";
- il budget giornaliero è il dato principale della Dashboard;
- il Salvadanaio usa la percentuale `percentuale_risparmio` salvata nella tabella `mesi`;
- il risparmio viene calcolato sull'entrata totale;
- le spese fisse sono sempre considerate impegnate;
- le spese variabili riducono il budget disponibile;
- Spese programmate e Spese fisse a scadenza sono solo promemoria e non toccano alcun calcolo;
- gli sforamenti giornalieri passano interi al giorno successivo (conto giornaliero puro);
- gli avanzi giornalieri vengono trasferiti integralmente al giorno immediatamente successivo;
- una modifica per volta;
- nessun refactoring o intervento non richiesto.

---

# Gestione dei commit

- eseguire il commit solo dopo il completamento delle verifiche obbligatorie;
- includere nel commit esclusivamente i file interessati dalla modifica;
- usare un messaggio breve e descrittivo;
- verificare dopo il commit che il working tree sia pulito.

---

# Gestione delle release

- repository remoto: `github.com/ldweb05/budget` (pubblico), remote `git@github.com:ldweb05/budget.git`;
- branch di lavoro e predefinito: `master`; commit diretti, senza pull request;
- essendo il repository pubblico, non devono mai essere committati `.env`, dump SQL, backup o file con dati personali;
- tag di release (solo in locale): `v1.1.0-env`, `v1.1.1`, `v1.2.0-dashboard-v2` (`5992a65`), `v3.0.0` (`5a9927c`, il più recente);
- tag di checkpoint (solo in locale): `checkpoint-salvadanaio`, `checkpoint-password-ui`, `stato-multiutente-completato`, `checkpoint-pre-link-documenti`; su GitHub è presente solo `checkpoint-pre-avanzo-mensile`;
- archivi locali `budget-v1.1.0-env.tar.gz` e `budget-v1.2.0-dashboard-v2.tar.gz`, esclusi da Git.

---

# Stato Dashboard v2

## Stato roadmap

Versione 2.1 completata:

- inserimento spese in meno di 10 secondi;
- Preferiti persistenti;
- ricerca veloce.

Versione 2.2:

- Grafici completati.

Versione 2.3

- Statistiche completate.
- Confronto mensile completato.

Gestione utenti e autenticazione tramite database completata:

- creata la tabella `utenti`;
- password memorizzate esclusivamente tramite `password_hash()`;
- credenziali verificate tramite `password_verify()`;
- introdotti i ruoli `admin` e `user`;
- cambio password dell'utente autenticato;
- gestione amministrativa di utenti, ruoli e stato attivo;
- autenticazione migrata dal file `.env` al database;
- eliminata la modifica del file `.env` dalla dashboard;
- aggiunta la funzionalità di logout.

Separazione area amministrativa e area utente completata:

- creata `admin.php` come pagina dedicata esclusivamente alla gestione utenti;
- reindirizzati gli utenti con ruolo `admin` da `login.php` verso `admin.php`;
- mantenuto `index.php` riservato agli utenti con ruolo `user`;
- impedito agli amministratori di visualizzare mesi, spese, grafici e Salvadanaio;
- limitata l'area admin a elenco utenti, creazione, modifica, attivazione, disattivazione, eliminazione, cambio password e logout;
- protetta `admin.php` consentendo l'accesso esclusivamente agli amministratori;
- protetta la dashboard finanziaria impedendo l'accesso agli amministratori;
- verificate sintassi, redirect e separazione delle autorizzazioni.

Isolamento completo dei dati finanziari completato:

- ogni tabella finanziaria è associata all'utente proprietario;
- tutte le query devono filtrare tramite `utente_id` oppure tramite join con `mesi` e verifica di `utente_id`;
- l'eliminazione di un utente elimina automaticamente tutti i suoi dati finanziari (`ON DELETE CASCADE`);
- la ricreazione dello stesso username non deve mai rendere visibili dati precedenti.

Spese programmate completate a livello applicativo e database:

- creata la migrazione `006_create_spese_programmate.sql`;
- create le tabelle `piani_spese_programmate` e `scadenze_spese_programmate`;
- aggiunta la pagina `www/spese_programmate.php`;
- supportate scadenze automatiche con frequenza in mesi;
- supportate scadenze manuali con date non regolari;
- aggiunta la visualizzazione delle rate del mese corrente e future;
- integrate le rate nel budget del mese di competenza;
- aggiunto il pagamento della singola rata;
- aggiunta la modifica di data e importo delle rate non pagate;
- aggiunta l'estinzione anticipata delle ultime rate residue;
- aggiunta l'eliminazione del piano e delle relative scadenze;
- mantenute la data di scadenza originaria e la data effettiva di pagamento;
- mantenuto l'isolamento completo per utente;
- mantenuta invariata la logica del Salvadanaio.

Regola di competenza delle rate:

- rata non pagata: mese della scadenza;
- rata pagata anticipatamente: mese del pagamento;
- rata pagata in ritardo: mese della scadenza originaria.

Prossimo intervento:

- eseguire la validazione completa dall'interfaccia;
- correggere esclusivamente eventuali anomalie;
- completare le verifiche finali;
- richiedere conferma prima del commit.


Sono state completate le seguenti modifiche:
- miglioramento responsive per smartphone e tablet;
- aggiunta del versamento automatico nel Salvadanaio durante la creazione di un nuovo mese;
- calcolo della quota iniziale usando l'entrata e la percentuale effettivamente salvate nella tabella `mesi`;
- collegamento della quota automatica al mese tramite `fondo_risparmio.mese_id`;
- aggiornamento della quota mensile senza duplicati tramite vincolo univoco su `mese_id`;
- aggiunta della migrazione `004_collega_salvadanaio_ai_mesi.sql`.

- calcolo del Salvadanaio tramite percentuale configurata nel database;
- calcolo del risparmio sull'entrata totale;
- calcolo del budget disponibile dopo risparmio, spese fisse e spese variabili;
- ripristino del collegamento al Salvadanaio nella Dashboard;
- aggiunta del form per il cambio password, temporaneamente basato sul file `.env`;
- maggiore evidenza visiva del budget giornaliero;
- semplificazione del riepilogo;
- autofocus sul campo descrizione della spesa;
- testo del pulsante aggiornato in "Aggiungi Spesa";
- chiarimento che le spese fisse sono già considerate nel budget.

---

# Checklist finale

1. leggere un solo file;
2. applicare la modifica esclusivamente tramite script Python;
3. eseguire `php -l` nel container Docker;
4. eseguire `git diff --check`;
5. eseguire `git diff`;
6. controllare che il diff contenga solo la modifica prevista;
7. creare il commit;
8. verificare che il working tree sia pulito.
## Percorso repository locale

Il repository locale del progetto Budget v2 si trova in:

/home/lorenzo/budget

Prima di iniziare qualsiasi attività verificare di trovarsi nella directory corretta:

cd /home/lorenzo/budget
git status

Il workflow operativo deve essere eseguito esclusivamente all'interno di questo repository.

---

# 2026-10-23 — Collegamento documenti alle Spese fisse

## Cosa è stato fatto

- Aggiunta la possibilità di collegare ogni spesa fissa a un documento esterno (Paperless-ngx o Google Drive) tramite semplice link.
- La descrizione della voce diventa cliccabile, in colore orangered con sottolineatura tratteggiata, solo se esiste un link; il documento si apre in una nuova scheda.
- Nel pannello "Gestisci Spese Esistenti" (ex "Elimina Spese Esistenti") ogni voce ha l'azione "Link" / "Modifica link", che mostra un campo per salvare, cambiare o rimuovere il link (campo vuoto = rimozione).
- Il form "Aggiungi Spese Fisse" ha un campo facoltativo "Link documento".

## File toccati

- `migrations/008_aggiungi_link_documento_spese_fisse.sql` (nuovo): colonna `spese_fisse.link_documento VARCHAR(1000) NULL`.
- `www/index.php`: funzione `normalizza_link_documento()`, azione `update_link_fissa`, inserimento con link in `add_fissa_nuova`, visualizzazione del link nell'elenco e nel pannello di gestione.

## Decisioni tecniche

- Solo URL salvato, nessuna integrazione con le API di Paperless o Google: scelta dell'utente per semplicità.
- Un solo link per voce: evita una tabella separata.
- Il link non viene riportato al mese successivo: ogni mese ha il proprio documento (es. bolletta del mese). Il nuovo mese crea comunque solo le voci predefinite Condominio e Telefono, senza copiare quelle del mese precedente.
- Accettati solo URL `http`/`https` validati con `parse_url` e `FILTER_VALIDATE_URL`, per impedire link `javascript:`; output sempre con `htmlspecialchars`; link aperti con `rel="noopener noreferrer"`.
- Query di aggiornamento filtrata per `utente_id` tramite join con `mesi`, come le altre azioni sulle spese fisse.

## Problemi incontrati

- Un link copiato dall'anteprima di Paperless (`/api/documents/<id>/preview/`) restituisce `401 Unauthorized`, perché l'API richiede un token. Va usato il link della pagina del documento (`/documents/<id>/details`).

## Attività collaterali della stessa sessione

- Punto di ripristino in `~/backups/budget/` (dump database e archivio file del 2026-10-23 10:16) e tag `checkpoint-pre-link-documenti`.
- Pulizia del repository: rimossi `www/index.php.old` (commit), `www/index.php.bak_prima_avanzo_v2` e `backup_pre_avanzo_mensile.sql` (non tracciati, conservati nel punto di ripristino).
- Repository GitHub `ldweb05/budget`: pubblicato `master` come branch predefinito; eliminato il vecchio `main`, che conteneva solo il README iniziale.

---

# 2026-10-23 — Spese fisse a scadenza

## Cosa è stato fatto

- Nuove voci di spesa fissa con cadenza non mensile (es. rata F24): ogni voce ha un importo e una data di scadenza reale per ogni rata, inserita manualmente.
- Nella card Spese Fisse della dashboard è stata aggiunta la sezione "Spese Fisse (NON considerate nel budget)": mostra le rate in scadenza nel mese (e quelle pagate nel mese), con checkbox PAGATO, numero rata, data di scadenza, data di pagamento e totale "Ancora da pagare".
- La rata viene scalata dal budget solo quando viene spuntata PAGATO, nel mese del pagamento.
- Nel Pannello Gestione Mese il riquadro "Spese Fisse a scadenza (NON nel budget)" permette di creare la voce, collegare un documento a ogni rata (anche pagata), modificare importo e data delle rate non pagate ed eliminare la voce.

## File toccati

- `migrations/009_create_spese_scadenza.sql` (nuovo): tabelle `voci_spese_scadenza` e `rate_spese_scadenza`.
- `www/index.php`: azioni, funzione `totale_rate_scadenza_pagate()`, sottrazione nei tre punti di calcolo del budget, sezione della dashboard e riquadro di gestione.

## Decisioni tecniche

- Tabelle dedicate invece di estendere le Spese programmate: l'utente considera le programmate (Amazon, PayPal, Scalapay) poco rilevanti e consultabili dal pulsante "Programmate", mentre queste devono restare in vista in dashboard. Un primo tentativo con un'opzione "scala solo quando pagata" sui piani programmati è stato annullato prima del commit (colonne rimosse dal database).
- Date sempre inserite a mano: con cadenze come 120 giorni la data reale non è calcolabile in modo affidabile.
- Competenza = mese del pagamento, anche per i pagamenti in ritardo (diverso dalle Spese programmate).
- Le rate non pagate e scadute restano visibili solo nel mese della scadenza, come richiesto; l'eventuale visualizzazione anche nei mesi successivi è un possibile miglioramento futuro.
- Conferma JavaScript sulla checkbox PAGATO, perché cambia il budget.
- Patch della parte grafica trasferita compressa in base64 e verificata con `md5sum` tra sandbox e Pi.

## Verifiche

- Test preventivo nel sandbox (PHP + MariaDB): creazione, PAGATO e rimozione, link (rifiuto di URL non http/https), modifica solo su rate non pagate, eliminazione, isolamento tra utenti, calcolo del budget e riporto dell'avanzo al mese successivo.
- Test funzionale reale nel browser da parte dell'utente: creazione voce, scadenza, link e calcolo.
- Punto di ripristino: dump e archivio del 2026-10-23 12:34 in `~/backups/budget/`, tag `checkpoint-pre-spese-scadenza`.

---

# 2026-10-23 — Ordinamento delle Spese fisse a scadenza

- Corretto l'ordinamento dell'elenco "Gestisci voci e rate" nel Pannello Gestione Mese, prima alfabetico per descrizione: ora le voci sono ordinate per prossima scadenza da pagare, quelle con tutte le rate pagate vanno in fondo e le rate di ogni voce sono in ordine di data.
- File toccato: `www/index.php` (solo la query dell'elenco; calcoli del budget e card della dashboard invariati).
- Punto di ripristino: tag `checkpoint-pre-ordine-scadenze` e backup del 2026-10-23 17:32 in `~/backups/budget/`.

---

# 2026-10-24 — Piani di pagamento per le Spese fisse a scadenza

## Cosa è stato fatto

- Le Spese fisse a scadenza sono ora organizzate in piani di pagamento: si crea il piano (nome + numero totale di rate) e poi si aggiungono le rate una alla volta sotto il piano (numero, data di scadenza, importo, link facoltativo).
- Il numero della rata è quello reale ("Rata 3/5"), proposto come successivo all'ultimo ma modificabile; anche le rate esistenti possono essere rinumerate e spostate in un altro piano.
- Nel Pannello Gestione Mese i piani sono collassabili (chiusi di default, stato aperto ricordato dal browser) e filtrabili con un campo "Cerca".
- La dashboard mostra "Rata N/Totale" usando il totale del piano.

## File toccati

- `migrations/010_piani_spese_scadenza.sql` (nuovo): colonna `voci_spese_scadenza.numero_rate`; indice univoco (`voce_id`, `numero_rata`) sostituito da indice normale.
- `www/index.php`: azioni `add_piano_scadenza`, `add_rata_scadenza`, `update_piano_scadenza`, `update_rata_scadenza` estesa (rimossa la vecchia `add_voce_scadenza`), riquadro "Gestisci piani e rate", funzione `apriChiudiPiano()`, "Rata N/Totale" in dashboard.

## Decisioni tecniche

- Nessuna nuova tabella: le "voci" diventano piani aggiungendo il totale delle rate, così calcolo del budget, PAGATO e link restano invariati.
- Indice univoco rimosso: con numero scelto dall'utente e spostamento tra piani avrebbe fatto fallire gli aggiornamenti senza avvisi; un eventuale doppione resta visibile e correggibile.
- Stato aperto/chiuso dei piani in `localStorage` con try/catch: è solo una comodità del singolo browser, la pagina funziona anche senza.

## Problemi incontrati

- Inizialmente ogni rata era stata creata come voce separata (sempre "Rata 1"): la nuova struttura a piani risolve il problema.
- Su richiesta dell'utente tutte le voci di prova (9 voci, nessuna rata pagata) sono state eliminate dal database per ricrearle con la nuova struttura; il primo piano ricreato ("Rottamazione 2023", 5 rate con link) è stato verificato.
- Script lunghi incollati nel terminale si troncavano: i trasferimenti in base64 vengono ora divisi in pezzi da circa 1000 caratteri, con controllo `md5sum` del file ricomposto.

## Punto di ripristino

- Tag `checkpoint-pre-piani-scadenza` e backup del 2026-10-24 08:20 in `~/backups/budget/`.

---

# 2026-10-24 — Riorganizzazione della dashboard

## Cosa è stato fatto

- Eliminato il Pannello Gestione Mese: "⚙️ Gestisci Spese Fisse" e "🗓️ Piani a scadenza (NON nel budget)" sono ora card autonome come le altre.
- Nuova disposizione: su computer due colonne indipendenti (sinistra budget, Aggiungi Spesa, Gestisci Spese Fisse, Piani; destra Spese Fisse con le scadenze, Ultime Spese Varie); su telefono una colonna con budget e Spese Fisse per primi.
- "Cambia Password" spostato in un popup aperto dal pulsante 🔑 del menu; il menu va a capo sugli schermi stretti.
- "Modifica Entrata e Salvadanaio" spostato nella pagina Salvadanaio, riferito al mese aperto nella dashboard; il titolo della pagina mostra la percentuale reale al posto di "(15%)" fisso.

## File toccati

- `www/index.php`: menu, `<dialog>` password, nuova disposizione delle card, link 🐷 con mese e anno, ritorno al Salvadanaio nell'azione `update_budget` (campo `torna`).
- `www/salvadanaio.php`: mese di riferimento validato, riquadro "Entrata e Salvadanaio", titolo con la percentuale, 🏠 Home verso il mese corretto.

## Decisioni tecniche

- Due colonne indipendenti invece di un layout "a mattoncini" automatico: aprendo o chiudendo un piano le card non cambiano colonna.
- Ordine su telefono ottenuto con `contents` + `order-N` sullo stesso HTML, senza duplicare markup.
- Popup con l'elemento nativo `<dialog>` (Esc, clic fuori e Annulla per chiudere), più adatto al telefono di un tooltip.
- Il modulo del Salvadanaio riusa l'azione `update_budget` di `index.php` per non duplicare la sincronizzazione del versamento automatico.

## Verifiche

- Test nel sandbox con Tailwind compilato localmente: screenshot a larghezza computer e telefono, apertura e chiusura del popup, salvataggio di entrata e percentuale con ritorno al Salvadanaio e versamento automatico aggiornato.
- Test funzionale reale nel browser da parte dell'utente.
- Punto di ripristino: tag `checkpoint-pre-riorganizzazione` e backup del 2026-10-24 09:13 in `~/backups/budget/`.

---

# 2026-10-24 — Ripeti password nel popup

- Aggiunti al popup "Cambia Password" il campo "Ripeti password" e l'icona 👁️ / 🙈 su entrambi i campi, come nella pagina di login.
- La password viene salvata solo se i due campi coincidono: controllo nel browser (messaggio in rosso, nessun invio) e nell'azione `update_password`; dopo il salvataggio compare "✅ Password aggiornata.".
- File toccato: `www/index.php`. Punto di ripristino: tag `checkpoint-pre-ripeti-password`.

---

# 2026-10-24 — Backup del database e avviso in dashboard

## Situazione trovata

- Esisteva già `~/budget-backup.sh` (crontab, domenica alle 03:30) che copia dump + `.env` sul disco del router con verifica dei checksum; funzionante dal 9 agosto, ma conservava solo 3 archivi e non segnalava gli errori.

## Cosa è stato fatto

- Backup portato a ogni notte alle 03:30 e storico remoto da 3 a 30 archivi (copie di script e crontab in `~/backups/`).
- Prova di ripristino dell'ultimo backup in un container MariaDB temporaneo senza volumi né porte: tutte le 10 tabelle con lo stesso numero di righe del database attivo.
- Nuova tabella `backup_stato` (migrazione 011); lo script registra `ok` a fine backup o `errore` con fase e dettaglio (trap `EXIT`, che intercetta anche gli `exit 1` dei controlli iniziali).
- Dashboard: avviso rosso o giallo in alto solo in caso di problema, riga "Ultimo backup del database" in fondo alla pagina.
- Su telefono rimosso lo scorrimento automatico verso "Aggiungi Spesa" causato da `autofocus`: il cursore va nel campo solo su schermi larghi.
- Nomi dei piani a scadenza in orangered, verde oliva chiaro al passaggio del mouse.
- Sicurezza: `.env` a `600`; punti di ripristino, cartella `~/backups` e log a `600`/`700`; eliminati un backup incompleto del 4 agosto, un residuo del 9 ottobre e una copia del vecchio `.env` con la configurazione Caddy/DuckDNS dismessa.

## File toccati

- Repository: `migrations/011_create_backup_stato.sql`, `www/index.php`.
- Raspberry (fuori dal repository): `~/budget-backup.sh`, crontab dell'utente `lorenzo`.

## Verifiche

- Errore simulato con un host inesistente: registrato `errore`, fase 7, "No route to host"; backup reale successivo registrato `ok`.
- Avviso rosso mostrato con una riga di prova inserita e poi rimossa.
- Punto di ripristino: tag `checkpoint-pre-avviso-backup`, backup del 2026-10-24 09:53 e copia dello script `~/backups/budget-backup.sh.bak-20261024-095306`.

# 2026-10-29 — Conto giornaliero puro e rate solo promemoria

## Problema

- "Oggi puoi spendere" restava fermo a -28 € da giorni: quando il saldo del mese era negativo la dashboard mostrava il saldo mensile invece del conto del giorno.
- Il saldo era negativo per errore: Spese programmate e Spese fisse a scadenza pagate venivano scalate dal budget, mentre per l'utente sono solo promemoria.
- Il prelievo automatico "Imprevisti" ignorava l'avanzo del mese precedente e ha registrato a ottobre 114,77 € non dovuti.

## Cosa è stato fatto (`www/index.php`)

- Budget giornaliero = quota giornaliera × giorno del mese + avanzo del mese precedente − spese varie fino a oggi; quota = (entrata − Salvadanaio − spese fisse) ÷ giorni del mese. Rimossa la redistribuzione degli sforamenti.
- Rate programmate e rate a scadenza pagate tolte dai tre calcoli: dashboard, riporto dell'avanzo al mese successivo, prelievo Imprevisti.
- Il prelievo Imprevisti ora considera anche l'avanzo del mese precedente (stesso saldo di "Disponibilità rimasta").
- Dati: cancellato il prelievo "Imprevisti - Ottobre 2026" (id 10, 114,77 €). Ottobre dopo la correzione: quota 12 €/giorno, saldo del mese +115,37 €, oggi +91,37 €.

## Decisioni

- Le spese fisse normali (es. Condominio, Telefono, Gas) restano nel calcolo.
- Avanzi positivi di fine mese riportati al primo giorno del mese successivo; sforamenti coperti dal Salvadanaio (comportamento già esistente).
- `avanzo_riportato` dei mesi passati non ricalcolato.

## Verifiche

- Test nel sandbox, `php -l` nel container, test nel browser dell'utente (cifre attese, spesa di prova da 1 € senza prelievo Imprevisti).
- Punto di ripristino: tag `checkpoint-pre-conto-giornaliero`, dump del 2026-10-29 10:11 in `~/backups/budget/`.

# 2026-10-29 — Revisione dei calcoli del budget

## Problemi trovati

- Prelievo "Imprevisti" calcolato solo all'inserimento di una spesa: non si riduceva cancellando una spesa e non partiva se il mese andava in rosso per altri motivi.
- Con percentuale 0% l'azione `update_budget` cancellava tutti i movimenti del mese nel Salvadanaio (anche il prelievo Imprevisti).
- Avanzo del mese precedente salvato una sola volta alla creazione del mese: le correzioni successive al mese precedente non venivano riportate.
- `statistiche.php` non filtrava per `utente_id` (mesi di tutti gli utenti) e non contava l'avanzo del mese precedente.
- Mese nuovo creato con entrata 900 € e 15% fissi.

## Cosa è stato fatto

- Nuovo `www/budget_calcoli.php`: `budget_riepilogo_mese()`, `budget_saldo_mese()`, `budget_avanzo_mese()` (avanzo calcolato al momento da novembre 2026), `budget_sincronizza_imprevisti()` (da ottobre 2026).
- `www/index.php`: avanzo spalmato sul mese da novembre 2026 (ottobre invariato, scelta dell'utente); Imprevisti sincronizzati a ogni caricamento della dashboard e dopo `update_budget`; rimosso il vecchio prelievo incrementale in `add_variabile`; `update_budget` con 0% cancella solo il versamento automatico; mese nuovo con entrata 0 e percentuale del mese precedente; avviso "Inserisci l'entrata".
- `www/statistiche.php`: tutte le query filtrate per utente e con prepared statement; stesso calcolo della dashboard.

## Decisioni dell'utente

- Avanzo positivo sommato al budget del mese e diviso per i giorni; Salvadanaio calcolato solo sull'entrata.
- Mattina: "oggi puoi spendere" include già la quota del giorno.
- Spese fisse del mese nuovo: solo Condominio e Telefono (le utenze variabili vanno tra le spese varie).
- Entrata variabile: mese nuovo a 0 €, da inserire dalla pagina Salvadanaio.

## Verifiche

- Sandbox con MariaDB e dati di ottobre: ottobre 91,37 € / 115,37 €; novembre 670 € → 640,37 € (21,35 €/giorno); correzione tardiva di ottobre riportata; prelievo che compare e sparisce; 0% senza perdita del prelievo; altro utente mai visibile.
- Test nel browser dell'utente su ottobre: dashboard, Statistiche, spesa di prova da 200 € con prelievo 84,63 € poi annullato.
- Punto di ripristino: tag `checkpoint-pre-revisione-calcoli`, dump e archivio del 2026-10-29 11:31 in `~/backups/budget/`.

# 2026-10-29 — Entrate extra

## Cosa è stato fatto

- Migrazione `012_create_entrate_extra.sql`: tabella `entrate_extra` e colonna `fondo_risparmio.entrata_extra_id` (univoca, FK con `ON DELETE CASCADE`).
- `www/budget_calcoli.php`: `budget_extra_mese()`, `budget_totale_extra()`, `budget_quota_extra_fino_a()`, `budget_sincronizza_extra()`; l'extra netto entra in `budget_riepilogo_mese()` (saldo, avanzo, Imprevisti, Statistiche).
- `www/index.php`: extra netto sommato alla disponibilità del mese e spalmato dal giorno di inserimento a fine mese in "Oggi puoi spendere"; riga "Entrate extra del mese"; versamenti degli extra ricalcolati in `update_budget`.
- `www/salvadanaio.php`: card "Entrate extra" con inserimento, elenco ed eliminazione (azioni `add_entrata_extra`, `delete_entrata_extra`, con verifica di `utente_id`).

## Decisioni dell'utente

- Percentuale del Salvadanaio applicata anche all'extra (290 € al 10%: 29 € al Salvadanaio, 261 € spalmati).
- Inserimento dalla pagina Salvadanaio; data sempre uguale al giorno di inserimento (per correggere si elimina e si reinserisce).

## Note tecniche

- Il versamento dell'extra ha `mese_id` NULL (il vincolo univoco `mese_id`+`tipo` è già usato dal versamento automatico del mese) ed è collegato all'extra tramite `entrata_extra_id`.

## Verifiche

- Sandbox: migrazione eseguita due volte senza errori; 290 € il 29/10 → +29 € al Salvadanaio, oggi 178,37 €, disponibilità 376,37 €; spalmatura dal giorno 15 su 30 giorni (16,31 € al giorno); cambio percentuale; eliminazione con cascata; extra di un altro utente non eliminabile.
- Test nel browser dell'utente: inserimento, dashboard, Statistiche, eliminazione.
- Punto di ripristino: tag `checkpoint-pre-entrate-extra`, dump e archivio del 2026-10-29 19:12 in `~/backups/budget/`.

# 2026-11-18 — Piani a scadenza: le rate pagate tornano a scalare il budget

## Problema

- L'utente ha pagato la prima rata di un nuovo Piano a scadenza e "Oggi puoi spendere" non è cambiato.
- Analisi: dal 2026-10-29 le rate a scadenza erano state rese solo promemoria insieme alle Spese programmate; l'utente ha deciso che per i Piani a scadenza vuole il comportamento opposto (uscita di cassa reale), mantenendo invece le Spese programmate come solo promemoria.

## Cosa è stato fatto

- `www/budget_calcoli.php`: nuova funzione `budget_totale_scadenza_pagate()`; il totale è sottratto nel `saldo` restituito da `budget_riepilogo_mese()`, usato sia da `budget_avanzo_mese()` (riporto al mese successivo) sia da `budget_sincronizza_imprevisti()` (prelievo "Imprevisti" dal Salvadanaio sullo sforamento).
- `www/index.php`: rimossa la funzione locale duplicata `totale_rate_scadenza_pagate()`, sostituita con `budget_totale_scadenza_pagate()`; il totale rate pagate nel mese è sottratto da `$budget_restante_mese`; nel calcolo giorno per giorno le rate pagate da inizio mese a oggi sono sommate a `$spese_fino_a_oggi`, con lo stesso effetto di una spesa variabile dal giorno del pagamento; stessa correzione nel calcolo dell'avanzo alla creazione di un nuovo mese (`crea_mese`).
- Nessuna modifica ai testi dell'interfaccia (card e popup di conferma): descrivevano già questo comportamento.
- Nessuna modifica alle Spese programmate, né a `scadenze_spese_programmate`/`piani_spese_programmate`.

## Decisioni dell'utente

- Le rate dei Piani a scadenza devono scalare "Oggi puoi spendere" dal giorno in cui vengono spuntate PAGATA, comportandosi come un normale sforamento (in rosso, es. "-20 €") se si va oltre la spesa giornaliera.
- Le Spese programmate restano invariate: solo promemoria, nessun effetto sul budget.

## Verifiche

- `php -l` nel container `web` su `budget_calcoli.php` e `index.php`.
- `git diff --check` e `git diff` per ogni file, nessun file fuori obiettivo toccato.
- Test nel browser dell'utente: riduzione di "Oggi puoi spendere" e di "Disponibilità rimasta" alla spunta PAGATO, sforamento in rosso se oltre la spesa giornaliera, importo di nuovo disponibile togliendo la spunta, nessuna regressione sulle Spese programmate.
- Punto di ripristino: tag `checkpoint-pre-scadenza-scala-budget`, dump e archivio del 2026-11-18 in `~/backups/budget/`.

# 2026-11-22 — Piani a scadenza: generazione automatica delle rate e rata cliccabile

## Problema

- L'utente, creando un piano a scadenza con molte rate (es. 24, trimestrali), doveva inserirle una alla volta.
- Inoltre, dopo aver collegato un link a una rata, la riga della rata nel pannello "Gestisci piani e rate" non era cliccabile: solo i pulsanti "Link"/"Modifica link" erano utilizzabili.

## Cosa e' stato fatto

- `www/index.php`: nuova funzione `aggiungi_mesi_sicuro()` (evita l'overflow di `strtotime` sui mesi corti) e nuova azione `genera_rate_scadenza`, che inserisce tutte le rate mancanti di un piano da una data di partenza, un importo fisso per rata e una periodicita (mensile, ogni 2/3/4/6 mesi, annuale), continuando dalla rata successiva all'ultima inserita.
- Nuovo pulsante "Genera" nel pannello "Piani a scadenza", visibile solo quando il piano ha ancora rate da inserire.
- La riga "Rata N/Totale · data · importo" diventa un link (stesso stile delle Spese Fisse: orangered, sottolineato a puntini, nuova scheda) quando la rata ha un `link_documento`; senza link resta testo semplice.

## Decisioni dell'utente

- La generazione automatica deve funzionare anche su piani parzialmente compilati, continuando dall'ultima rata inserita.
- La rata con link deve comportarsi come le Spese Fisse: testo cliccabile, non solo pulsanti separati.

## Verifiche

- `php -l` nel container `web` su `index.php` per entrambe le modifiche.
- `git diff --check` e `git diff`, nessun file fuori obiettivo toccato.
- Test nel browser dell'utente: generazione corretta delle date (es. trimestrale da 22-11 a 22-02-2027 e cosi via) fino al totale rate del piano, pulsante "Genera" assente sui piani completi; rata con link cliccabile e apre in nuova scheda, rata senza link resta testo semplice, pulsanti "Link"/"Modifica link" e "Modifica" invariati.
- Punti di ripristino: tag `checkpoint-pre-genera-rate` (commit `0a2ee3c`) e `checkpoint-pre-link-rata` (commit `f850458`), dump e archivi del 2026-11-22 in `~/backups/budget/`.

# 2026-11-28 — Password dimenticata via notifica ntfy

## Problema

- L'utente non riusciva più ad accedere a Budget (password dimenticata) e ha chiesto due cose: un accesso di emergenza e un meccanismo di recupero password per il futuro.
- Il progetto non ha infrastruttura email/SMTP: la classica "email con link di reset" non era praticabile.

## Cosa è stato fatto

- Accesso di emergenza: password temporanea generata e impostata direttamente nel database per l'utente `lorenzo`.
- Nuova funzionalità "Password dimenticata?": l'utente ha scelto (dopo una prima ipotesi a domanda segreta, abbandonata) il recupero tramite notifica ntfy.sh, già usato da altri script del Mini PC.
- `migrations/013_recupero_password.sql`: colonne `utenti.ntfy_topic` e `utenti.deve_cambiare_password`.
- `www/password_dimenticata.php` (nuova, pagina pubblica): genera una password temporanea casuale, la salva con `password_hash()`, imposta `deve_cambiare_password = 1` e la invia via notifica ntfy al topic dell'utente; messaggio di esito sempre identico per non rivelare se l'utente esiste.
- `www/config.php`: nuova funzione `invia_notifica_ntfy()` (POST a `https://ntfy.sh/<topic>` con `file_get_contents()`/`stream_context_create()`, senza richiedere l'estensione curl); `controlla_autenticazione()` reindirizza a `cambia_password_obbligatoria.php` finché il flag resta attivo.
- `www/cambia_password_obbligatoria.php` (nuova): pagina dedicata al cambio password obbligatorio dopo un reset.
- `www/login.php`: link "Password dimenticata?", redirect immediato a `cambia_password_obbligatoria.php` se il flag è attivo dopo il login.
- `www/index.php` e `www/admin.php`: nuova voce di menu "Recupero" per configurare il proprio `ntfy_topic`; il cambio password volontario azzera anch'esso `deve_cambiare_password`.

## Decisioni tecniche

- Topic ntfy personale per utente (non un unico topic condiviso), configurabile sia per l'utente `lorenzo` sia per `admin`.
- Topic salvato in chiaro: non è una credenziale, solo un identificativo di instradamento della notifica (stesso livello di sicurezza già accettato per gli altri script del Mini PC).
- Messaggio di esito identico in ogni caso, per non permettere l'enumerazione degli username.
- Colonne `domanda_segreta`/`risposta_segreta_hash` del primo tentativo (domanda segreta, poi abbandonato) create per errore sul database e rimosse prima del commit.

## Problemi incontrati

- Dopo il reset, in una scheda del browser già aperta in precedenza il login non dava né errore né accesso: causato da cookie di sessione vecchi accumulati durante i test, risolto ripulendo i cookie del sito (non le password salvate); nessun bug nel codice.

## Verifiche

- `php -l` nel container `web` su tutti i file nuovi e modificati; `git diff --check`.
- Test funzionale reale dell'utente: notifica ntfy ricevuta con la nuova password, cambio password obbligatorio al primo accesso, login regolare dopo la pulizia dei cookie.
- Punto di ripristino: tag `checkpoint-pre-recupero-password`, dump e archivio del 2026-11-28 in `~/backups/budget/`.

---

# 2026-11-30 — Nome di sessione dedicato (budget_sid)

## Problema

- Tutte le app PHP sullo stesso IP del Mini PC condividono di default lo stesso nome di cookie di sessione (`PHPSESSID`); i cookie non distinguono le porte, quindi un'altra app sullo stesso IP (anche in HTTPS, con un cookie `Secure`) potrebbe in futuro interferire con il login di Budget.

## Cosa è stato fatto

- Aggiunto `session_name('budget_sid')` prima di ogni `session_start()`: `www/login.php`, `www/logout.php`, `www/config.php` (dentro `controlla_autenticazione()`), `www/cambia_password_obbligatoria.php`.

## Verifiche

- `php -l` nel container `web` sui 4 file.
- `git diff --check` e `git diff`.
- Test funzionale reale dell'utente: login e logout regolari, cookie `budget_sid` al posto di `PHPSESSID`.
- Punto di ripristino: tag `checkpoint-pre-session-name`, archivio del 2026-11-30 in `~/backup-budget-pre-session-name-30-11-2026.tar.gz`.

---

# 2026-11-30 — Pagamento anticipato e indicatore Saldato per i Piani a scadenza

## Problema

- L'utente aveva pagato in anticipo alcune rate con scadenza in un mese futuro, ma il checkbox PAGATO compare solo nella card della dashboard per le rate con scadenza nel mese visualizzato: non c'era modo di registrarle come pagate oggi senza aspettare il mese di scadenza.
- Mancava inoltre un modo per vedere a colpo d'occhio quali piani fossero completamente saldati.

## Cosa è stato fatto

- `www/index.php`: aggiunto un link "Paga ora" / "Annulla pagamento" a ogni rata nel pannello "Gestisci piani e rate" (che mostra sempre tutte le rate di tutti i mesi), che richiama la stessa azione `toggle_rata_scadenza` già usata nella dashboard (data di pagamento = oggi); nessuna modifica al calcolo del budget, già corretto per le rate pagate in un mese diverso dalla scadenza.
- `www/index.php`: aggiunta la variabile `$rs_piano_saldato` (vero quando il piano ha almeno una rata inserita, nessuna rata non pagata residua e, se il totale rate è impostato, tutte le rate sono state inserite) e la relativa etichetta "✅ Saldato" accanto al nome del piano.

## Decisioni tecniche

- Nessuna modifica al backend/calcolo del budget: la regola "rata pagata in un mese diverso dalla scadenza scala il budget del mese del pagamento" esisteva già.
- L'etichetta "Saldato" è calcolata ad ogni caricamento della pagina, non memorizzata nel database: appare o scompare automaticamente in base allo stato reale delle rate.

## Verifiche

- `php -l` nel container `web`, `git diff`.
- Test funzionale reale dell'utente: pagamento anticipato di una rata con scadenza futura dal pannello "Gestisci piani e rate", corretto scalo dal budget del mese corrente, etichetta "✅ Saldato" comparsa su un piano completamente pagato.
- Punti di ripristino: tag `checkpoint-pre-pagato-gestisci-rate` e `checkpoint-pre-badge-saldato`, archivi del 2026-11-30 in `~/backup-budget-pre-pagato-gestisci-rate-30-11-2026.tar.gz` e `~/backup-budget-pre-badge-saldato-30-11-2026.tar.gz`.

---

# 2026-12-01 — L'avanzo torna a sommarsi per intero al primo giorno del mese

## Problema

- Il 1° dicembre 2026 l'utente si aspettava che "Oggi puoi spendere" mostrasse l'avanzo di novembre (positivo) sommato per intero alla quota di oggi, ma la dashboard mostrava solo una piccola frazione dell'avanzo (spalmata su tutti i giorni di dicembre), coerente con la modifica del 29-10-2026 ("avanzo spalmato sul mese da novembre").
- L'utente ha chiarito di aver deciso in seguito di tornare al comportamento precedente (avanzo intero sul primo giorno), ma questa decisione non risultava da nessun commit successivo al 29-10-2026 né dalla documentazione: il codice e `functional_spec.md` riportavano ancora la formula "spalmata", con tanto di esempio numerico verificato.

## Cosa è stato fatto

- `www/index.php`: rimossa la variabile `$avanzo_spalmato` e la sua ramificazione nel calcolo del budget del mese corrente; `$avanzo_primo_giorno` ora è sempre uguale all'avanzo calcolato (`$avanzo_riportato`), e `$budget_variabile_iniziale` non include più l'avanzo (che quindi non entra più nella divisione per i giorni del mese, `$quota_giornaliera`). L'avanzo continua a essere calcolato al momento tramite `budget_avanzo_mese()` in `budget_calcoli.php` (non toccato): resta immediato il riflesso di una correzione al mese precedente.
- Nessuna modifica a `budget_calcoli.php`: la funzione `budget_avanzo_spalmato()` resta usata internamente da `budget_avanzo_mese()` per decidere se leggere la colonna `avanzo_riportato` (mesi fino a ottobre 2026) o ricalcolare dal saldo del mese precedente (da novembre 2026 in poi); questa parte "calcolata al momento" non è stata rimessa in discussione, solo il modo in cui l'avanzo entra nel budget giornaliero del mese corrente.

## Decisioni tecniche

- L'avanzo del mese precedente si somma per intero al budget disponibile del primo giorno del mese nuovo; da lì in poi continua a scorrere giorno per giorno come un residuo normale (stessa logica cumulata già esistente, invariata).

## Verifiche

- `docker compose exec -T web php -l /var/www/html/index.php`: nessun errore di sintassi.
- `git diff -- www/index.php`: solo il blocco dell'avanzo modificato, nessun altro file toccato.
- Test funzionale reale dell'utente il 01-12-2026: "Oggi puoi spendere" ha mostrato correttamente l'avanzo di novembre sommato per intero alla quota di oggi (64 €); confermato anche il comportamento di riporto giorno per giorno nei giorni successivi (se avanza una somma, si somma alla quota del giorno dopo; se si spende tutto, il giorno dopo riparte dalla sola quota).
- Punto di ripristino: tag `checkpoint-pre-fix-avanzo-primo-giorno`, dump del database e archivio del 01-12-2026 in `~/backups/budget/`.

---

# 2026-12-01 — Piani ultimati: pagina dedicata per i piani saldati

## Problema

- Nel pannello "Gestisci piani e rate" della dashboard i piani con etichetta "✅ Saldato" restavano mescolati a quelli ancora attivi, rendendo l'elenco via via più lungo e meno pratico da consultare.
- L'utente ha chiesto di spostare i piani saldati fuori dall'elenco principale, in una pagina separata, mantenendo intatte tutte le azioni disponibili (Elimina, Annulla pagamento, Modifica, Link, + Rata, Genera).

## Cosa è stato fatto

- `www/config.php`: spostate (senza modifiche di logica) le funzioni condivise `normalizza_link_documento()`, `data_scadenza_valida()` e `aggiungi_mesi_sicuro()`, prima definite privatamente in `index.php`, in modo da renderle disponibili anche alla nuova pagina.
- `www/index.php`: rimosse le stesse 3 funzioni (ora in `config.php`); nel pannello "Gestisci piani e rate" i piani saldati vengono ora esclusi dal ciclo (`continue`), e sopra l'elenco compare il link "Piani ultimati (N) →" quando ce n'è almeno uno, verso la nuova pagina.
- `www/piani_scadenza_ultimati.php` (nuovo file): pagina dedicata ai soli piani saldati, con la stessa query, lo stesso calcolo di `$rs_piano_saldato`, lo stesso markup ad accordion e gli stessi handler di azione del pannello originale (reindirizzati su sé stessa anziché su `index.php`), più un link "← Torna al Budget". Omessi il form "Crea piano" (non pertinente qui) e il filtro per mese/anno attivo (la pagina mostra tutti i piani saldati, indipendentemente dal mese). Lo stato aperto/chiuso dell'accordion è salvato in `localStorage` con una chiave dedicata (`piani_ultimati_aperti`), distinta da quella della dashboard (`piani_aperti`), per evitare interferenze tra le due pagine.

## Decisioni tecniche

- Nessuna modifica allo schema del database: il concetto di "piano saldato" resta calcolato al volo da `$rs_piano_saldato`, non memorizzato.
- Le 3 funzioni di validazione/utility sono condivise tramite `config.php` invece di essere duplicate, per avere un'unica fonte di verità tra `index.php` e la nuova pagina.

## Verifiche

- `docker compose exec -T web php -l` sui tre file coinvolti: nessun errore di sintassi.
- `git diff --check` e `git diff` su `www/config.php`, `www/index.php`: corrispondenza esatta con quanto verificato in sandbox prima del trasferimento.
- Test funzionale reale dell'utente: pannello "Gestisci piani e rate" senza più piani saldati e con il link "Piani ultimati (N) →" visibile; piano saldato correttamente visualizzato ed operativo nella nuova pagina.

---

# 2026-12-11 — Carte: tracciamento carte ricaricabili con collegamento facoltativo alle spese

## Problema

- L'utente ha diverse carte di debito ricaricabili (es. Postepay, N26) prive di un'app per controllare il saldo, costringendolo a verificarlo agli sportelli ATM.
- Richiesta: poter aggiungere queste carte all'app e, quando si registra una spesa qualsiasi, indicare facoltativamente con quale carta è stata pagata, scalandone automaticamente il saldo; il comportamento esistente deve restare invariato di default (nessun impatto se non si sceglie una carta).
- Richiesta successiva: una pagina dedicata alle carte, dove cliccando su una carta si vede lo storico dei movimenti.
- Chiarimento del modello: le ricariche mensili (es. 200 € il 27 di ogni mese) devono accumularsi a quanto resta del mese precedente, mai azzerarsi — quindi non un singolo saldo iniziale ma uno storico di ricariche sommato nel tempo.

## Cosa è stato fatto

- `migrations/014_create_carte.sql` (nuova): tabella `carte` (id, utente_id, nome, creato_il) e tabella `ricariche_carte` (id, carta_id, importo, data_ricarica, descrizione, creato_il); colonna `spese_variabili.carta_id` (nullable, default NULL, `ON DELETE SET NULL`) per il collegamento facoltativo.
- `www/carte.php` (nuovo file): pagina dedicata con elenco delle carte dell'utente e saldo calcolato al volo (somma ricariche − somma spese collegate, mai un totale salvato); form per creare una carta e per registrarne una ricarica (riusa `data_scadenza_valida()` di `config.php` per validare la data); cliccando su una carta si apre il dettaglio con lo storico cronologico di ricariche e spese collegate, con saldo progressivo dopo ogni movimento. Eliminare una carta elimina le sue ricariche ma non le spese variabili collegate, che perdono solo il riferimento.
- `www/index.php`: aggiunto il link "💳 Carte" nel menu della dashboard; nel form "Aggiungi Spesa" aggiunto un menu a tendina facoltativo "Pagato con carta" (mostrato solo se l'utente ha almeno una carta, default "nessuna"); l'handler `add_variabile` valida la carta scelta (deve appartenere all'utente, altrimenti NULL) e la salva in `spese_variabili.carta_id`; nell'elenco "Ultime Spese Varie" la carta collegata, se presente, viene mostrata accanto alla data.

## Decisioni tecniche

- Modello a "ricariche" (storico) invece di un singolo campo saldo, per rispecchiare l'esempio dell'utente: ogni ricarica mensile si somma a quanto resta, senza mai azzerare il saldo precedente.
- Saldo di una carta sempre calcolato al volo via `SUM`, mai memorizzato — stesso principio già usato per "piano saldato" nella feature Piani ultimati.
- `spese_variabili` non ha una funzione di modifica (solo aggiunta/eliminazione): questo semplifica il calcolo del saldo, che non deve gestire rettifiche da spese modificate.
- Nessun impatto sul calcolo del budget giornaliero/mensile: le carte sono un tracciamento puramente informativo.

## Verifiche

- `docker compose exec -T web php -l` su `carte.php` e `index.php`: nessun errore di sintassi.
- `md5sum` dei file trasferiti verificato contro il sandbox prima e dopo il trasferimento (trasferimento via archivio tar.gz caricato per FTP dall'utente, dopo due tentativi falliti di trascrizione manuale di contenuto base64 in chat).
- Corretti i permessi di `carte.php` (creato con `600` dall'estrazione del tar, portato a `644` come gli altri file).
- Test funzionale reale dell'utente: creazione di una carta e di una ricarica di prova, spesa variabile collegata alla carta, saldo e storico aggiornati correttamente, etichetta della carta visibile nell'elenco "Ultime Spese Varie".
- Punto di ripristino: tag `checkpoint-pre-carte`, dump del database e archivio file dell'11-12-2026 in `~/backups/budget/`.

---

# 2026-12-12 — Unificazione identità git della cronologia

## Problema

- La cronologia git conteneva due identità diverse per lo stesso autore, entrambe già con l'email corretta `ldweb05@gmail.com` ma con nome non uniforme: `Lorenzo Diana` (73 commit) e `Lorenzo` (12 commit).

## Cosa è stato fatto

- Backup completo della cartella del repository in `~/budget-backup-12-12-2026` prima di qualsiasi modifica.
- Impostata l'identità locale (`git config user.name "Lorenzo"`, `user.email "ldweb05@gmail.com"`).
- Installato `git-filter-repo` (pacchetto Debian) e creato un file mailmap che unifica `Lorenzo Diana <ldweb05@gmail.com>` in `Lorenzo <ldweb05@gmail.com>`.
- Riscritta l'intera cronologia (85 commit, tutti i branch e tag) con `git filter-repo --mailmap`; ripristinato il remote `origin` (rimosso automaticamente da filter-repo per sicurezza).
- Push forzato di `master` e di tutti i 12 tag checkpoint su GitHub.

## Verifiche

- Dopo la riscrittura: `git log --all --format='%an <%ae>'` mostra un'unica identità, `Lorenzo <ldweb05@gmail.com>`, su tutti gli 85 commit (autore e committer).
- Tutti i 12 tag checkpoint presenti dopo la riscrittura e pushati correttamente.
- Nessuna altra copia locale del repository da riallineare (solo GitHub e Mini PC).
- Commit finale dopo la riscrittura: `ab3178d` (ultimo commit, "Carte: tracciamento facoltativo di carte ricaricabili collegate alle spese").

---

# 2026-12-12 — Riordino dashboard: Spese Fisse NON considerate dopo Ultime Spese Varie

## Problema

- Nella colonna destra della dashboard il riquadro "📌 Spese Fisse (NON considerate nel budget)" (rate a scadenza del mese) era posizionato subito dopo "📌 Spese Fisse (già considerate nel budget)" e prima di "🕒 Ultime Spese Varie". Richiesta: spostarlo sotto "Ultime Spese Varie".

## Cosa è stato fatto

- `www/index.php`: separato il box "Spese Fisse (già considerate nel budget)" (rimasto `order-2`) dal box "Spese Fisse (NON considerate nel budget)" (prima racchiusi nello stesso `<div>`), ora in un proprio contenitore con `order-7`; il box "🕒 Ultime Spese Varie" (`order-4`, invariato) resta fisicamente tra i due nel markup, cosi' su desktop appare nell'ordine: Spese Fisse già considerate, Ultime Spese Varie, Spese Fisse NON considerate.

## Verifiche

- `docker compose exec -T web php -l /var/www/html/index.php`: nessun errore di sintassi.
- `git diff --check` e `git diff --stat` in sandbox: 38 inserimenti, 36 eliminazioni, nessun'altra riga toccata.
- Permessi di `www/index.php` e della cartella `www` corretti a `644`/`755` dopo l'estrazione del tar (impostati `600`/`700` dall'archivio).
- Test visivo reale dell'utente: ordine confermato corretto sulla dashboard, nessuna funzionalità rotta (spunte pagamento, link, modifica rate).
- Punto di ripristino: tag `checkpoint-pre-riordino-spese-fisse`, dump del database e archivio file del 12-12-2026 in `~/backups/budget/`.

---

# 16-12-2026 — Ricariche delle carte nel budget mensile, senza quota al Salvadanaio

## Problema

- Le ricariche registrate sulle carte (feature dell'11-12-2026) erano puramente informative: non incidevano sulla disponibilita' mensile ne' sul budget giornaliero. L'utente ha chiesto che una ricarica si sommi all'entrata del mese, ma che la percentuale del Salvadanaio NON venga prelevata su di essa.

## Cosa e' stato fatto

- `www/budget_calcoli.php`: nuova funzione `budget_totale_ricariche_carte()` (somma delle ricariche del mese, competenza = mese di `data_ricarica`, join con `carte` per `utente_id`, prepared statement); il totale e' sommato a `$budget_mese` in `budget_riepilogo_mese()` ed esposto come `totale_ricariche_carte`. Si propaga automaticamente a saldo del mese, avanzo riportato (`budget_avanzo_mese()`), prelievo Imprevisti (`budget_sincronizza_imprevisti()`) e Statistiche.
- `www/index.php`: totale ricariche del mese sommato a `$budget_restante_mese`; nuova query delle ricariche da inizio mese a oggi (BETWEEN, stesso schema delle rate pagate) sommata nel calcolo di "Oggi puoi spendere"; la quota giornaliera NON cambia; nuova riga "Ricariche carte del mese (senza quota Salvadanaio)" nel riepilogo della dashboard.
- `www/carte.php`: solo testi — commento iniziale, sottotitolo dell'header e i due messaggi di conferma eliminazione carta (eliminare una carta ora toglie dal budget anche le sue ricariche).
- Documentazione: `functional_spec.md` (sezione Carte, regola Salvadanaio, formula del budget giornaliero), `roadmap.md`, `prossimo_passo.md`, `README.md`.

## Decisioni tecniche

- Nessuna migrazione al database: `ricariche_carte` ha gia' `data_ricarica` e il collegamento all'utente tramite `carte`.
- La percentuale del mese continua a calcolarsi solo sull'entrata mensile (e sulle entrate extra): sulle ricariche non viene generato alcun movimento nel Salvadanaio. Differenza voluta rispetto alle Entrate extra, che la percentuale la applicano.
- Competenza = mese della ricarica; nel budget giornaliero la ricarica conta per intero dal giorno della ricarica in avanti, non spalmata sui giorni rimanenti e non retroattiva sui giorni passati. Una ricarica con data futura entra subito nella disponibilita' del mese ma nel giornaliero solo dal giorno indicato; una retrodatata al mese precedente aumenta l'avanzo riportato (calcolato al momento).
- `crea_mese` NON modificato: il suo calcolo inline dell'avanzo scrive la colonna `avanzo_riportato`, letta solo per mesi fino a ottobre 2026; da novembre 2026 l'avanzo e' ricalcolato al momento da `budget_riepilogo_mese()`, che include gia' le ricariche (stesso motivo per cui quel calcolo inline non include le entrate extra).
- `statistiche.php` non toccato: usa `budget_riepilogo_mese()`, quindi le ricariche entrano automaticamente nei saldi e nei confronti.
- Tutto calcolato al volo, nessun totale salvato: eliminando una ricarica o una carta il contributo esce subito dal budget; le ricariche gia' presenti a dicembre sono entrate nel calcolo dal momento del rilascio.

## Verifiche

- Patch testate nel sandbox (clone pubblico a `18cd9cd`): unicita' dei contesti, round-trip degli script con md5 coincidenti, `git diff --check` pulito. Per i documenti il sandbox era momentaneamente irraggiungibile: ancore verbatim dai documenti letti in sessione e controllo di unicita' su tutti i file prima di qualsiasi scrittura.
- `php -l` nel container `web` su tutti e 3 i file: nessun errore di sintassi.
- `git diff --check` pulito; diff del codice: 3 file, 62 inserimenti, 7 eliminazioni, nessun file fuori obiettivo.
- Test funzionale reale dell'utente il 16-12-2026: esito positivo (ricarica da 100 euro: +100 su "Oggi puoi spendere" e sulla disponibilita', Salvadanaio intatto, spesa con carta regolare, eliminazione della ricarica reversibile, Statistiche allineate).
- Punto di ripristino: tag `checkpoint-pre-ricariche-carte-budget` su `18cd9cd`, dump del database e archivio file del 15-12-2026 in `~/backups/budget/`.
