# Prossimo passo

## Stato attuale

Completato:

- collegamento dei movimenti automatici del Salvadanaio al mese (`mese_id`);
- gestione separata di versamenti e prelievi automatici tramite chiave univoca (`mese_id`, `tipo`);
- aggiornamento automatico della quota del Salvadanaio quando cambiano entrata o percentuale;
- modifica dell'entrata mensile;
- modifica della percentuale del Salvadanaio;
- validazione della percentuale (0-100%);
- gestione degli sforamenti con visualizzazione del budget negativo;
- registrazione automatica degli imprevisti nel Salvadanaio;
- versamenti manuali aggiuntivi indipendenti dalla percentuale;
- prelievi manuali dal Salvadanaio;
- isolamento dei dati per utente;
- budget giornaliero come conto giornaliero puro: quota fissa al giorno, avanzi e sforamenti passati interi al giorno successivo (2026-10-29);
- trasferimento integrale degli avanzi al giorno immediatamente successivo;
- Spese programmate con piani e singole scadenze;
- generazione automatica delle rate con frequenza in mesi;
- inserimento manuale di scadenze non regolari;
- Spese programmate solo come promemoria, escluse da ogni calcolo (2026-10-29);
- pagamento della singola rata;
- modifica di data e importo delle rate non pagate;
- estinzione anticipata delle ultime rate residue;
- eliminazione del piano e delle relative scadenze;
- conservazione della scadenza originaria e della data effettiva di pagamento;
- isolamento multiutente delle Spese programmate.
- collegamento facoltativo delle Spese fisse a un documento esterno (Paperless-ngx o Google Drive) tramite link, con descrizione cliccabile in colore orangered (2026-10-23).
- Spese fisse a scadenza (es. rate F24): rate con date reali, visibili nella dashboard sotto "Spese Fisse (NON considerate nel budget)", scalate dal budget solo quando pagate nel mese del pagamento, con link documento per rata (2026-10-23).
- Spese fisse a scadenza organizzate in piani di pagamento (nome + numero di rate) con rate aggiunte una alla volta, "Rata N/Totale", piani collassabili e filtro di ricerca (2026-10-24).
- Riorganizzazione della dashboard: card autonome in due colonne senza spazi vuoti, ordine dedicato su telefono, Cambia Password in un popup dal menu, Entrata e percentuale nella pagina Salvadanaio (2026-10-24).
- Backup del database ogni notte sul disco del router (ultimi 30), ripristino provato, esito in `backup_stato` e avviso in dashboard se il backup non riesce (2026-10-24).
- accesso remoto esclusivamente tramite tunnel WireGuard, HTTP sulla porta `8085`.
- revisione dei calcoli (2026-10-29): avanzo spalmato sul mese da novembre (comportamento tornato indietro il 01-12-2026, vedi sotto), avanzo calcolato al momento, Imprevisti sempre uguali allo sforamento, mese nuovo con entrata 0, Statistiche allineate e filtrate per utente.
- entrate extra (2026-10-29): dalla pagina Salvadanaio, quota al Salvadanaio e resto spalmato dal giorno di inserimento a fine mese.
- Piani a scadenza: le rate pagate tornano a scalare il saldo del mese, il riporto dell'avanzo al mese successivo e il budget giornaliero dal giorno del pagamento, come una spesa variabile; Spese programmate confermate come solo promemoria (18-11-2026).
- Piani a scadenza: pulsante "Genera" per creare automaticamente le rate mancanti di un piano, indicando la prossima scadenza, l'importo per rata e la periodicita (mensile, ogni 2/3/4/6 mesi, annuale) (22-11-2026).
- Piani a scadenza: la riga della rata con link documento e' ora cliccabile e apre il link, come le Spese Fisse (22-11-2026).
- Password dimenticata: reset tramite notifica ntfy con password temporanea generata automaticamente e cambio password obbligatorio al primo accesso; ogni utente configura il proprio topic ntfy dal menu (28-11-2026).
- Nome di sessione dedicato (`budget_sid`) per evitare conflitti con altre app PHP sullo stesso IP (30-11-2026).
- Piani a scadenza: link "Paga ora"/"Annulla pagamento" nel pannello "Gestisci piani e rate" per pagare subito una rata con scadenza futura, ed etichetta automatica "✅ Saldato" quando un piano risulta completamente pagato (30-11-2026).
- Avanzo del mese precedente: tornato a sommarsi per intero al primo giorno del mese nuovo invece di essere spalmato su tutti i giorni (01-12-2026).
- Piani ultimati: i piani con etichetta "✅ Saldato" sono spostati dal pannello "Gestisci piani e rate" della dashboard a una nuova pagina dedicata `piani_scadenza_ultimati.php`, raggiungibile dal link "Piani ultimati (N) →", con parità di funzionalità (Elimina, Annulla pagamento, Modifica, Link, + Rata, Genera) (01-12-2026).
- Carte: nuova pagina dedicata `carte.php` per tracciare il saldo delle carte di debito ricaricabili (ricariche cumulative, storico movimenti); collegamento facoltativo di una carta a ogni spesa variabile dal form "Aggiungi Spesa" (11-12-2026).
- Ricariche delle carte nel budget: ogni ricarica si somma alla disponibilita' del mese della sua data, per intero e senza quota al Salvadanaio; entra in "Oggi puoi spendere" dal giorno della ricarica, nell'avanzo riportato, nel prelievo Imprevisti e nelle Statistiche (16-12-2026).

## Prossimo intervento

### Validazione completa dall'interfaccia

0. Il 1° novembre 2026: creare il mese, verificare l'avviso "Inserisci l'entrata", inserire l'entrata e controllare la quota giornaliera con l'avanzo di ottobre spalmato.
1. Verificare al cambio giorno che l'avanzo venga trasferito integralmente al solo giorno successivo.
2. Verificare che uno sforamento passi intero al giorno successivo e si recuperi con le quote seguenti.
3. Creare un piano automatico mensile.
4. Creare un piano manuale con scadenze irregolari.
5. Verificare la visualizzazione delle rate del mese corrente.
6. Verificare che le rate dei Piani a scadenza modifichino il budget giornaliero dal giorno del pagamento (dal 18-11-2026); le rate delle Spese programmate restano invece senza effetto.
7. Segnare una rata come pagata.
8. Modificare una rata non pagata.
9. Estinguere anticipatamente le ultime rate residue.
10. Eliminare un piano di prova.
11. Verificare che il Salvadanaio non venga modificato.
12. Verificare che un utente non possa vedere o modificare dati di altri utenti.

### Successivo intervento concreto

Dopo la validazione completa:

- correggere esclusivamente eventuali anomalie emerse;
- eseguire le verifiche finali;
- controllare i diff;
- preparare il commit solo dopo conferma esplicita.

## Ambiente operativo

Servizi Docker Compose:

- PHP: `web`
- Database MariaDB: `db`

Container:

- `budget-web`
- `budget-db`

Tutti i comandi devono iniziare con:

cd ~/budget &&

PHP deve essere eseguito esclusivamente nel servizio Docker `web`.

MariaDB deve essere utilizzato esclusivamente nel servizio Docker `db` tramite il client `mariadb`.

Non utilizzare PHP o database installati sul Mini PC.

## Workflow operativo

1. Analisi mirata.
2. Lettura di un solo file.
3. Individuazione della sola modifica necessaria.
4. Patch tramite script Python.
5. Nessuna modifica manuale.
6. Verifica PHP nel container.
7. Test pertinenti.
8. Aggiornamento documentazione.
9. git diff --check
10. git diff
11. git status
12. Richiesta conferma.
13. Commit solo dopo conferma.

## Verifiche finali

- php -l nel container web;
- test funzionali;
- git diff --check;
- git diff;
- git status.

Nota: il progetto non dispone di test automatici.
