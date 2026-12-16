# Functional Specification - Budget v2

## Scopo

Questo documento descrive il funzionamento dell'applicazione.

Non descrive il codice ma le regole funzionali che dovranno essere rispettate.

---

# Principio fondamentale

L'applicazione deve sempre rispondere ad una sola domanda:

> Quanto posso spendere oggi senza compromettere il resto del mese?

Ogni funzione dovrà contribuire a questo obiettivo.

---

# Entrate

Quando viene registrata una nuova entrata:

1. viene registrata nello storico;
2. viene calcolata automaticamente la percentuale destinata al Salvadanaio;
3. il relativo importo viene accantonato;
4. il budget disponibile viene ricalcolato.

## Entrate extra

Durante il mese si possono aggiungere entrate extra dalla pagina Salvadanaio (descrizione e importo; la data è sempre il giorno dell'inserimento):

- la percentuale del Salvadanaio del mese si applica anche all'extra (es. 290 € al 10%: 29 € al Salvadanaio, 261 € da spendere);
- la parte da spendere è divisa in parti uguali dal giorno di inserimento (compreso) all'ultimo giorno del mese e si somma alla quota giornaliera; se il giorno è in negativo, il negativo diminuisce della quota dell'extra;
- l'extra entra nel saldo del mese, nell'avanzo riportato al mese successivo, nel prelievo Imprevisti e nelle Statistiche;
- eliminando un extra viene eliminato anche il suo versamento al Salvadanaio; cambiando la percentuale del mese i versamenti degli extra vengono ricalcolati.

---

# Salvadanaio

Il Salvadanaio:

- utilizza una percentuale configurabile e modificabile dall'utente;
- entrata mensile e percentuale del mese si modificano dalla pagina Salvadanaio, riferite al mese aperto nella dashboard;
- riceve automaticamente una quota di ogni nuova entrata (entrata mensile ed entrate extra; mai sulle ricariche delle carte, vedi sezione Carte);
- aggiorna automaticamente la quota quando cambiano entrata o percentuale;
- collega ogni movimento automatico al relativo mese;
- consente versamenti manuali aggiuntivi indipendenti dalla percentuale;
- consente prelievi manuali;
- copre automaticamente gli imprevisti quando il budget mensile viene superato: il prelievo "Imprevisti" del mese è ricalcolato a ogni modifica ed è sempre uguale allo sforamento del mese (0 se il mese è in attivo o l'entrata non è ancora inserita);
- registra gli imprevisti come movimento permanente del Salvadanaio;
- non partecipa al budget giornaliero;
- non viene mostrato nella dashboard principale;
- è consultabile solo entrando nella sezione dedicata.

---

# Spese fisse

Le spese fisse:

- sono permanenti;
- vengono considerate impegnate dal primo giorno del mese;
- vengono sempre incluse nel calcolo del budget disponibile;
- possono essere collegate facoltativamente a un documento esterno (Paperless-ngx o Google Drive) tramite un semplice link, uno per voce;
- se una voce ha un link, la descrizione diventa cliccabile, è evidenziata in colore orangered e apre il documento in una nuova scheda; senza link resta testo normale;
- il link si può aggiungere, modificare o rimuovere anche sulle voci già presenti nel mese;
- il link appartiene al singolo mese e non viene riportato sulle voci del mese successivo;
- il link non influisce in alcun modo sui calcoli del budget.

---

# Spese fisse a scadenza

Le Spese fisse a scadenza sono impegni importanti con date di scadenza reali non mensili (es. rate F24, scadenze ogni 120 giorni).

Sono distinte dalle Spese programmate (acquisti rateali poco rilevanti, consultabili dal pulsante "Programmate") e restano sempre in vista nella dashboard, nella card Spese Fisse, sotto la sezione "Spese Fisse (NON considerate nel budget)".

Sono organizzate in piani di pagamento (es. "Rottamazione 2023", "F24 Cedolare secca 2024"). Ogni piano appartiene all'utente autenticato e contiene:

- nome del piano;
- numero totale di rate previste;
- le rate, ciascuna con numero della rata, data di scadenza reale, importo e link facoltativo. Possono essere aggiunte una alla volta, oppure (dal 22-11-2026) generate automaticamente per tutte quelle mancanti indicando la prossima scadenza, l'importo per rata e la periodicita (mensile, ogni 2/3/4/6 mesi, annuale).

Il numero della rata viene proposto come successivo all'ultimo inserito ma è modificabile (un piano già avviato può partire, per esempio, dalla rata 15). Le rate sono mostrate come "Rata N/Totale".

Regole:

- una rata non pagata è visibile solo nel mese della propria scadenza e non viene scalata dal budget;
- dal 18-11-2026 una rata spuntata PAGATO scala il budget giornaliero e la disponibilità del mese, come una spesa variabile, a partire dal giorno del pagamento (data di pagamento = giorno in cui viene spuntata);
- se viene pagata in un mese diverso dalla scadenza, compare anche nel mese del pagamento, come pagata;
- dal 30-11-2026 una rata con scadenza in un mese futuro non ancora visualizzato può essere pagata subito ("Paga ora" nel pannello "Gestisci piani e rate"): la data di pagamento resta comunque quella odierna e l'importo scala il budget del mese in cui viene effettivamente pagata, non quello della scadenza;
- togliendo la spunta l'importo torna disponibile;
- importo e data sono modificabili solo sulle rate non pagate; numero della rata e piano di appartenenza sono sempre modificabili (una rata può essere spostata in un altro piano);
- il numero totale di rate del piano è modificabile;
- ogni rata può essere collegata a un documento esterno (Paperless-ngx o Google Drive) tramite link, anche dopo il pagamento, con la stessa resa delle spese fisse (descrizione cliccabile in orangered);
- l'eliminazione di un piano elimina tutte le sue rate;
- nella card "Piani a scadenza" della dashboard i piani sono collassabili (chiusi di default, il browser ricorda quelli aperti), ordinati per prossima scadenza da pagare (piani senza rate in alto, saldati in fondo) e filtrabili con un campo di ricerca testuale (es. "F24", "Cedolare 2024");
- dal 30-11-2026 un piano con tutte le rate inserite pagate (tutte, se è impostato il numero totale di rate) mostra automaticamente l'etichetta "✅ Saldato" accanto al nome, senza bisogno di alcuna azione manuale;
- dal 01-12-2026 i piani saldati non compaiono più nel pannello "Gestisci piani e rate" della dashboard: vengono spostati nella pagina dedicata "Piani ultimati" (`piani_scadenza_ultimati.php`), raggiungibile dal link "Piani ultimati (N) →" sopra l'elenco, con le stesse azioni disponibili (Elimina, Annulla pagamento, Modifica, Link, + Rata, Genera);
- non generano movimenti diretti sul Salvadanaio, ma uno sforamento causato da una rata pagata viene coperto dal prelievo "Imprevisti" come qualunque altro sforamento; rispettano l'isolamento dei dati per utente.

---

# Carte

Le Carte tracciano le carte di debito ricaricabili dell'utente (es. Postepay, N26). Il saldo della carta resta un tracciamento informativo; dal 16-12-2026 le ricariche entrano anche nel calcolo del budget del mese.

- dal 11-12-2026 l'utente puo' creare una o piu' carte dalla pagina dedicata `carte.php` (link "💳 Carte" nel menu della dashboard);
- ogni carta ha un saldo calcolato al volo come somma delle ricariche registrate meno somma delle spese variabili collegate ad essa (mai un totale salvato da tenere sincronizzato);
- dalla pagina di una carta si registrano le ricariche (importo, data, nota facoltativa) che si sommano a quanto gia' presente, accumulandosi nel tempo senza mai azzerarsi;
- dal 16-12-2026 ogni ricarica conta come entrata del mese della sua data, per l'intero importo e SENZA alcuna quota al Salvadanaio (la percentuale del mese si applica solo all'entrata mensile e alle entrate extra);
- la ricarica entra nella disponibilita' del mese, nell'avanzo riportato al mese successivo, nel prelievo "Imprevisti" e nelle Statistiche; in "Oggi puoi spendere" conta per intero dal giorno della ricarica in avanti, non spalmata sui giorni rimanenti e non retroattiva sui giorni gia' passati (la quota giornaliera resta invariata);
- una ricarica con data futura nello stesso mese entra subito nella disponibilita' del mese ma nel budget giornaliero solo dal giorno indicato; una ricarica retrodatata a un mese precedente aumenta l'avanzo riportato (calcolato al momento);
- eliminando una ricarica, o l'intera carta che elimina le sue ricariche, il suo contributo esce dal budget del mese;
- nel form "Aggiungi Spesa" della dashboard e' disponibile, solo se l'utente ha almeno una carta, un menu a tendina facoltativo "Pagato con carta" (default "nessuna"): selezionando una carta, l'importo della spesa viene scalato automaticamente dal saldo di quella carta;
- questo comportamento e' interamente opzionale e non cambia in alcun modo il funzionamento esistente delle spese variabili quando non si seleziona alcuna carta;
- nell'elenco "Ultime Spese Varie" della dashboard, le spese collegate a una carta mostrano il nome della carta accanto alla data;
- la pagina di dettaglio di una carta mostra lo storico cronologico di ricariche e spese con il saldo progressivo dopo ogni movimento;
- l'eliminazione di una carta elimina anche le sue ricariche (e quindi il loro contributo al budget del mese), ma le spese variabili gia' registrate restano: perdono solo il collegamento alla carta; rispettano l'isolamento dei dati per utente.

---

# Spese programmate

Le Spese programmate rappresentano impegni economici futuri già conosciuti ma con durata limitata.

Non sono spese fisse e non vengono trasformate automaticamente in spese fisse.

Ogni piano appartiene all'utente autenticato e contiene:

- descrizione;
- importo totale;
- numero delle rate;
- importo della rata;
- modalità delle scadenze;
- eventuale prima scadenza;
- eventuale frequenza in mesi;
- note.

Le scadenze possono essere create in due modalità:

- automatica, con generazione periodica mensile, bimestrale, trimestrale o con altra frequenza espressa in mesi;
- manuale, inserendo direttamente tutte le date reali quando non seguono una periodicità regolare.

Ogni rata è registrata come singola scadenza con:

- numero della rata;
- importo;
- data di scadenza;
- stato pagato;
- eventuale data di pagamento.

Le rate sono solo promemoria: non riducono il budget disponibile né il budget giornaliero (2026-10-29).

La data di competenza viene determinata così:

- una rata non pagata appartiene al mese della scadenza;
- una rata pagata anticipatamente appartiene al mese del pagamento;
- una rata pagata in ritardo resta attribuita al mese della scadenza originaria.

Una rata pagata non viene duplicata tra le spese variabili.

L'utente può:

- segnare una singola rata come pagata;
- modificare data e importo delle sole rate non pagate;
- estinguere anticipatamente una o più delle ultime rate residue;
- eliminare un intero piano e le relative scadenze.

L'estinzione anticipata mantiene le date originariamente programmate nello storico e registra la data effettiva del pagamento.

Le Spese programmate:

- non modificano la percentuale del Salvadanaio;
- non generano automaticamente movimenti nel Salvadanaio;
- non alterano la logica delle spese fisse;
- rispettano sempre l'isolamento dei dati per utente.

---

# Budget giornaliero

Il budget giornaliero rappresenta l'unico importo realmente spendibile.

La dashboard deve mostrare principalmente questo valore.

---

# Redistribuzione automatica

Se una giornata termina con un avanzo:

- l'intero residuo viene trasferito alla disponibilità del giorno immediatamente successivo;
- l'avanzo non viene suddiviso tra tutti i giorni rimanenti;
- se il residuo non viene utilizzato nel giorno successivo, continua a trasferirsi integralmente al giorno seguente.

Se una giornata termina con uno sforamento:

- lo sforamento viene trasferito integralmente al giorno successivo, che parte quindi in negativo;
- non viene redistribuito sui giorni rimanenti;
- si recupera con le quote dei giorni seguenti (es. quota 8 €: -4 €, poi 4 €, poi 12 €).

Formula (dal 01-12-2026): budget giornaliero = quota giornaliera × giorno del mese + avanzo del mese precedente − spese varie fino a oggi − rate dei Piani a scadenza pagate fino a oggi, con quota giornaliera = (entrata − Salvadanaio − spese fisse) ÷ giorni del mese. Dal 16-12-2026 si sommano anche le ricariche delle carte registrate da inizio mese a oggi, per intero e senza quota al Salvadanaio. L'avanzo si somma per intero al primo giorno del mese nuovo, non è diviso tra i giorni del mese. Il Salvadanaio si calcola solo sull'entrata, non sull'avanzo. Esempio: entrata 670 €, 10%, spese fisse 78 €, avanzo 80 € → quota giornaliera (670 − 67 − 78) ÷ 30 = 17,50 € al giorno; il 1° del mese si dispone di 17,50 + 80 = 97,50 €.

Dal 01-11-2026 al 30-11-2026 l'avanzo veniva invece spalmato su tutti i giorni del mese; dal 01-12-2026 si torna a sommarlo interamente al primo giorno, come fino a ottobre 2026.

Le Spese programmate sono solo promemoria e non entrano nel calcolo; le rate dei Piani a scadenza, invece, scalano il saldo nel mese in cui vengono spuntate PAGATO (vedi sezione "Spese fisse a scadenza").

L'avanzo del mese precedente è calcolato al momento (da novembre 2026): una correzione al mese precedente si riflette subito sul mese successivo. Se il mese precedente chiude in negativo l'avanzo è 0 e lo sforamento è coperto dal Salvadanaio.

Un mese nuovo nasce con entrata 0 €, la percentuale del mese precedente e le spese fisse Condominio e Telefono non spuntate e senza link; finché l'entrata è 0 la dashboard mostra l'avviso "Inserisci l'entrata".

Il valore negativo viene evidenziato in rosso. L'ultimo giorno del mese coincide con il saldo del mese.

Quando il saldo del mese (avanzo del mese precedente compreso) diventa negativo, il movimento "Imprevisti" del Salvadanaio è uguale allo sforamento e a fine mese lo copre; il mese successivo riparte senza debiti. La pagina Statistiche usa lo stesso calcolo della dashboard.

Il ricalcolo deve essere completamente automatico.

---

# Dashboard

La schermata iniziale deve mostrare principalmente:

- Budget disponibile oggi;
- Giorni rimanenti;
- Stato del budget.

Le altre informazioni devono essere secondarie.

---

# Recupero password

Se un utente dimentica la password:

- dalla pagina di accesso può usare il link "Password dimenticata?";
- inserendo il proprio nome utente, se l'account esiste ed ha configurato un topic di notifica (ntfy.sh) riceve una nuova password temporanea generata automaticamente;
- il messaggio di conferma è sempre lo stesso, indipendentemente dal fatto che l'utente esista o abbia il recupero configurato, per non rivelare informazioni a chi tenta l'accesso;
- al primo accesso con la password temporanea, l'utente è obbligato a impostarne una nuova prima di poter usare il resto dell'app;
- ogni utente configura il proprio topic di notifica da un'apposita voce di menu, sia nell'area utente sia nell'area amministrativa.

---

# Backup del database

- Il database viene salvato automaticamente ogni notte sul disco esterno collegato al router; vengono conservati gli ultimi 30 backup.
- Se l'ultimo backup non è riuscito, la dashboard mostra in alto un avviso rosso con data, motivo (fase in cui si è fermato) e data dell'ultimo backup riuscito.
- Se non risulta alcun backup riuscito da più di 2 giorni, la dashboard mostra un avviso giallo con l'ultimo avvio del Raspberry (utile per riconoscere una mancanza di corrente).
- Se tutto è regolare non compare alcun avviso: in fondo alla pagina resta solo la riga "Ultimo backup del database: … ✓".

---

Questo documento rappresenta la base funzionale della versione 2 del progetto.
