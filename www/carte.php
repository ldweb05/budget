<?php
include 'config.php';
controlla_autenticazione();

if (($_SESSION['ruolo'] ?? '') === 'admin') {
    header('Location: admin.php');
    exit;
}

include 'db.php';
date_default_timezone_set('Europe/Rome');
$utente_id = intval($_SESSION['utente_id'] ?? 0);

// ---------------------------------------------------------
// GESTIONE AZIONI (POST / GET)
// Il saldo delle carte resta un tracciamento informativo; da
// dicembre 2026 le ricariche entrano anche nel budget del mese
// della data_ricarica (per intero, senza quota al Salvadanaio).
// ---------------------------------------------------------

// Azione: Crea una nuova carta
if (isset($_POST['add_carta'])) {
    $nome = trim($_POST['nome'] ?? '');
    if ($nome !== '' && mb_strlen($nome) <= 100) {
        $stmt = $conn->prepare("INSERT INTO carte (utente_id, nome) VALUES (?, ?)");
        $stmt->bind_param("is", $utente_id, $nome);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: carte.php");
    exit;
}

// Azione: Elimina una carta (le spese collegate restano, perdono solo il riferimento)
if (isset($_GET['delete_carta'])) {
    $id_carta = intval($_GET['delete_carta']);
    $stmt = $conn->prepare("DELETE FROM carte WHERE id = ? AND utente_id = ?");
    $stmt->bind_param("ii", $id_carta, $utente_id);
    $stmt->execute();
    $stmt->close();
    header("Location: carte.php");
    exit;
}

// Azione: Registra una ricarica su una carta
if (isset($_POST['add_ricarica'])) {
    $id_carta = intval($_POST['id_carta'] ?? 0);
    $importo = round(floatval($_POST['importo'] ?? 0), 2);
    // data_scadenza_valida() e' definita in config.php: valida un formato Y-m-d generico,
    // riutilizzata qui senza duplicare la logica.
    $data_ricarica = data_scadenza_valida($_POST['data_ricarica'] ?? '');
    $descrizione = trim($_POST['descrizione'] ?? '');
    if ($descrizione === '') {
        $descrizione = null;
    }
    if ($importo > 0 && $data_ricarica !== false) {
        $stmt = $conn->prepare(
            "INSERT INTO ricariche_carte (carta_id, importo, data_ricarica, descrizione)
             SELECT id, ?, ?, ? FROM carte WHERE id = ? AND utente_id = ?"
        );
        $stmt->bind_param("dssii", $importo, $data_ricarica, $descrizione, $id_carta, $utente_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: carte.php?carta_id=$id_carta");
    exit;
}

// Azione: Elimina una ricarica
if (isset($_GET['delete_ricarica'])) {
    $id_ricarica = intval($_GET['delete_ricarica']);
    $id_carta_redirect = 0;
    $stmt = $conn->prepare(
        "SELECT rc.carta_id FROM ricariche_carte rc INNER JOIN carte c ON c.id = rc.carta_id WHERE rc.id = ? AND c.utente_id = ?"
    );
    $stmt->bind_param("ii", $id_ricarica, $utente_id);
    $stmt->execute();
    $riga_ricarica = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($riga_ricarica) {
        $id_carta_redirect = intval($riga_ricarica['carta_id']);
        $stmt = $conn->prepare(
            "DELETE rc FROM ricariche_carte rc INNER JOIN carte c ON c.id = rc.carta_id WHERE rc.id = ? AND c.utente_id = ?"
        );
        $stmt->bind_param("ii", $id_ricarica, $utente_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: carte.php" . ($id_carta_redirect > 0 ? "?carta_id=$id_carta_redirect" : ""));
    exit;
}

// ---------------------------------------------------------
// Elenco carte dell'utente con saldo attuale
// (somma ricariche - somma spese collegate, calcolato al volo)
// ---------------------------------------------------------
$cc_carte_stmt = $conn->prepare(
    "SELECT c.id, c.nome,
            COALESCE((SELECT SUM(rc.importo) FROM ricariche_carte rc WHERE rc.carta_id = c.id), 0) AS totale_ricariche,
            COALESCE((SELECT SUM(sv.importo) FROM spese_variabili sv WHERE sv.carta_id = c.id), 0) AS totale_spese
     FROM carte c
     WHERE c.utente_id = ?
     ORDER BY c.nome"
);
$cc_carte_stmt->bind_param("i", $utente_id);
$cc_carte_stmt->execute();
$cc_carte = $cc_carte_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cc_carte_stmt->close();

// Carta eventualmente selezionata per vedere lo storico
$cc_carta_id_sel = intval($_GET['carta_id'] ?? 0);
$cc_carta_sel = null;
$cc_movimenti = [];
if ($cc_carta_id_sel > 0) {
    foreach ($cc_carte as $cc_candidata) {
        if (intval($cc_candidata['id']) === $cc_carta_id_sel) {
            $cc_carta_sel = $cc_candidata;
            break;
        }
    }
}

if ($cc_carta_sel !== null) {
    $cc_ric_stmt = $conn->prepare("SELECT id, importo, data_ricarica, descrizione FROM ricariche_carte WHERE carta_id = ?");
    $cc_ric_stmt->bind_param("i", $cc_carta_id_sel);
    $cc_ric_stmt->execute();
    foreach ($cc_ric_stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $cc_r) {
        $cc_movimenti[] = [
            'tipo' => 'ricarica',
            'data' => $cc_r['data_ricarica'],
            'importo' => floatval($cc_r['importo']),
            'etichetta' => ($cc_r['descrizione'] !== null && $cc_r['descrizione'] !== '') ? $cc_r['descrizione'] : 'Ricarica',
            'id' => intval($cc_r['id']),
        ];
    }
    $cc_ric_stmt->close();

    $cc_sp_stmt = $conn->prepare(
        "SELECT sv.id, sv.importo, sv.data_spesa, sv.descrizione
         FROM spese_variabili sv
         INNER JOIN mesi m ON m.id = sv.mese_id
         WHERE sv.carta_id = ? AND m.utente_id = ?"
    );
    $cc_sp_stmt->bind_param("ii", $cc_carta_id_sel, $utente_id);
    $cc_sp_stmt->execute();
    foreach ($cc_sp_stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $cc_s) {
        $cc_movimenti[] = [
            'tipo' => 'spesa',
            'data' => $cc_s['data_spesa'],
            'importo' => -floatval($cc_s['importo']),
            'etichetta' => $cc_s['descrizione'],
            'id' => intval($cc_s['id']),
        ];
    }
    $cc_sp_stmt->close();

    // Ordine cronologico decrescente (piu' recenti in alto); a parita' di data,
    // id piu' alto (inserimento piu' recente) prima.
    usort($cc_movimenti, function ($cc_a, $cc_b) {
        if ($cc_a['data'] !== $cc_b['data']) {
            return strcmp($cc_b['data'], $cc_a['data']);
        }
        return $cc_b['id'] <=> $cc_a['id'];
    });

    // Saldo progressivo: si parte dal saldo attuale e si risale all'indietro,
    // cosi' il movimento piu' recente mostra gia' il saldo di oggi.
    $cc_saldo_progressivo = floatval($cc_carta_sel['totale_ricariche']) - floatval($cc_carta_sel['totale_spese']);
    foreach ($cc_movimenti as &$cc_mov) {
        $cc_mov['saldo_dopo'] = $cc_saldo_progressivo;
        $cc_saldo_progressivo -= $cc_mov['importo'];
    }
    unset($cc_mov);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte - Budget Familiare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans min-h-screen pb-12">

    <header class="bg-[#008080] text-white py-3 shadow-md sticky top-0 z-40 px-4">
        <div class="max-w-4xl mx-auto flex flex-col gap-3 sm:flex-row sm:justify-between sm:items-center">
            <div class="text-left">
                <h1 class="text-lg font-bold tracking-wide">💳 LE MIE CARTE</h1>
                <p class="text-xs opacity-90">Carte ricaricabili - le ricariche entrano nel budget del mese, senza quota Salvadanaio</p>
            </div>
            <div>
                <a href="index.php" class="bg-white/20 hover:bg-white/30 text-white text-xs font-semibold px-3 py-1.5 rounded-xl border border-white/20 transition">
                    ← Torna al Budget
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 mt-6 space-y-6">

        <?php if ($cc_carta_sel === null): ?>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-sm font-bold text-gray-700 mb-3">+ Nuova carta</h3>
            <form method="POST" class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="nome" maxlength="100" placeholder="Es. Postepay, N26..." required class="flex-1 px-3 py-2 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit" name="add_carta" class="bg-[#008080] text-white font-semibold px-4 py-2 rounded-xl text-sm shadow-sm hover:bg-[#006666] transition">Aggiungi carta</button>
            </form>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-sm font-bold text-gray-700 mb-3">Le tue carte</h3>
            <?php if (count($cc_carte) === 0): ?>
                <p class="text-xs text-gray-400 py-2">Nessuna carta registrata. Aggiungine una qui sopra.</p>
            <?php endif; ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($cc_carte as $cc_carta):
                    $cc_saldo = floatval($cc_carta['totale_ricariche']) - floatval($cc_carta['totale_spese']);
                ?>
                <div class="py-3 flex justify-between items-center gap-2">
                    <a href="carte.php?carta_id=<?php echo intval($cc_carta['id']); ?>" class="text-sm font-bold text-[#FF4500] hover:underline">
                        💳 <?php echo htmlspecialchars($cc_carta['nome']); ?>
                    </a>
                    <span class="flex items-center gap-3 shrink-0">
                        <span class="text-sm font-bold <?php echo $cc_saldo < 0 ? 'text-red-500' : 'text-green-600'; ?>">
                            <?php echo number_format($cc_saldo, 2, ',', '.'); ?> €
                        </span>
                        <a href="carte.php?delete_carta=<?php echo intval($cc_carta['id']); ?>" onclick="return confirm('Eliminare questa carta? Le sue ricariche non conteranno più nel budget del mese; le spese già registrate resteranno, perderanno solo il collegamento.')" class="text-red-400 text-xs font-bold hover:underline">Elimina</a>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php else: ?>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <div class="flex justify-between items-start gap-2 mb-1">
                <div>
                    <a href="carte.php" class="text-xs text-gray-400 hover:underline">← Tutte le carte</a>
                    <h2 class="text-base font-bold text-gray-700 mt-1">💳 <?php echo htmlspecialchars($cc_carta_sel['nome']); ?></h2>
                </div>
                <a href="carte.php?delete_carta=<?php echo $cc_carta_id_sel; ?>" onclick="return confirm('Eliminare questa carta? Le sue ricariche non conteranno più nel budget del mese; le spese già registrate resteranno, perderanno solo il collegamento.')" class="text-red-400 text-xs font-bold hover:underline shrink-0">Elimina carta</a>
            </div>
            <p class="text-xs text-gray-400 mb-3">Saldo attuale</p>
            <p class="text-3xl font-bold <?php echo (floatval($cc_carta_sel['totale_ricariche']) - floatval($cc_carta_sel['totale_spese'])) < 0 ? 'text-red-500' : 'text-green-600'; ?>">
                <?php echo number_format(floatval($cc_carta_sel['totale_ricariche']) - floatval($cc_carta_sel['totale_spese']), 2, ',', '.'); ?> €
            </p>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-sm font-bold text-gray-700 mb-3">+ Ricarica</h3>
            <form method="POST" class="grid grid-cols-2 gap-2">
                <input type="hidden" name="id_carta" value="<?php echo $cc_carta_id_sel; ?>">
                <input type="number" step="0.01" min="0.01" name="importo" placeholder="€ importo" required class="px-3 py-2 border rounded-xl bg-gray-50 text-sm font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                <input type="date" name="data_ricarica" required value="<?php echo date('Y-m-d'); ?>" class="px-3 py-2 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <input type="text" name="descrizione" maxlength="255" placeholder="Nota (facoltativa)" class="col-span-2 px-3 py-2 border rounded-xl bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit" name="add_ricarica" class="col-span-2 bg-[#008080] text-white font-semibold py-2 rounded-xl text-sm shadow-sm hover:bg-[#006666] transition">Registra ricarica</button>
            </form>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-sm font-bold text-gray-700 mb-3">Storico movimenti</h3>
            <?php if (count($cc_movimenti) === 0): ?>
                <p class="text-xs text-gray-400 py-2">Nessun movimento registrato.</p>
            <?php endif; ?>
            <ul class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                <?php foreach ($cc_movimenti as $cc_mov): ?>
                <li class="py-2 flex justify-between items-center gap-2 text-xs">
                    <span class="text-gray-600">
                        <?php echo date('d/m/Y', strtotime($cc_mov['data'])); ?>
                        ·
                        <?php echo htmlspecialchars($cc_mov['etichetta']); ?>
                        <?php if ($cc_mov['tipo'] === 'ricarica'): ?>
                            · <a href="carte.php?delete_ricarica=<?php echo $cc_mov['id']; ?>" onclick="return confirm('Eliminare questa ricarica?')" class="text-red-400 hover:underline">Elimina</a>
                        <?php endif; ?>
                    </span>
                    <span class="text-right shrink-0">
                        <span class="font-bold <?php echo $cc_mov['importo'] < 0 ? 'text-red-500' : 'text-green-600'; ?>">
                            <?php echo $cc_mov['importo'] < 0 ? '-' : '+'; ?><?php echo number_format(abs($cc_mov['importo']), 2, ',', '.'); ?> €
                        </span>
                        <br>
                        <span class="text-[10px] text-gray-400">saldo: <?php echo number_format($cc_mov['saldo_dopo'], 2, ',', '.'); ?> €</span>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php endif; ?>

    </main>
</body>
</html>
