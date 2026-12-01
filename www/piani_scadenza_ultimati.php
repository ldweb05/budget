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
// Stessa logica di index.php per i Piani a scadenza, qui si
// reindirizza sempre su questa pagina (nessun mese/anno attivo).
// ---------------------------------------------------------

// Azione: Aggiunge una rata (numero, scadenza, importo, link facoltativo) sotto un piano
if (isset($_POST['add_rata_scadenza'])) {
    $id_piano = intval($_POST['id_piano'] ?? 0);
    $numero_rata = intval($_POST['numero_rata'] ?? 0);
    $data_rata = data_scadenza_valida($_POST['data_rata'] ?? '');
    $importo_rata = round(floatval($_POST['importo_rata'] ?? 0), 2);
    $link_documento = normalizza_link_documento($_POST['link_rata'] ?? '');
    if ($link_documento === false) {
        $link_documento = null;
    }
    if ($id_piano > 0 && $numero_rata > 0 && $numero_rata <= 600 && $data_rata !== false && $importo_rata > 0) {
        $stmt = $conn->prepare(
            "INSERT INTO rate_spese_scadenza (voce_id, numero_rata, importo, data_scadenza, link_documento)
             SELECT id, ?, ?, ?, ? FROM voci_spese_scadenza WHERE id = ? AND utente_id = ?"
        );
        $stmt->bind_param("idssii", $numero_rata, $importo_rata, $data_rata, $link_documento, $id_piano, $utente_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Genera automaticamente le rate mancanti di un piano (prima scadenza + periodicità)
if (isset($_POST['genera_rate_scadenza'])) {
    $id_piano = intval($_POST['id_piano'] ?? 0);
    $data_prima_rata = data_scadenza_valida($_POST['data_prima_rata'] ?? '');
    $importo_rata = round(floatval($_POST['importo_rata'] ?? 0), 2);
    $frequenza_mesi = intval($_POST['frequenza_mesi'] ?? 0);
    $frequenze_valide = [1, 2, 3, 4, 6, 12];

    if ($id_piano > 0 && $data_prima_rata !== false && $importo_rata > 0 && in_array($frequenza_mesi, $frequenze_valide, true)) {
        $piano_stmt = $conn->prepare(
            "SELECT numero_rate,
                    (SELECT COALESCE(MAX(r.numero_rata), 0) FROM rate_spese_scadenza r WHERE r.voce_id = voci_spese_scadenza.id) AS ultimo_numero
             FROM voci_spese_scadenza WHERE id = ? AND utente_id = ?"
        );
        $piano_stmt->bind_param("ii", $id_piano, $utente_id);
        $piano_stmt->execute();
        $piano_info = $piano_stmt->get_result()->fetch_assoc();
        $piano_stmt->close();

        if ($piano_info && $piano_info['numero_rate'] !== null) {
            $numero_rate_totali = intval($piano_info['numero_rate']);
            $ultimo_numero = intval($piano_info['ultimo_numero']);
            $data_rata_corrente = $data_prima_rata;

            $insert_stmt = $conn->prepare(
                "INSERT INTO rate_spese_scadenza (voce_id, numero_rata, importo, data_scadenza)
                 SELECT id, ?, ?, ? FROM voci_spese_scadenza WHERE id = ? AND utente_id = ?"
            );

            for ($numero_rata = $ultimo_numero + 1; $numero_rata <= $numero_rate_totali; $numero_rata++) {
                $insert_stmt->bind_param("idsii", $numero_rata, $importo_rata, $data_rata_corrente, $id_piano, $utente_id);
                $insert_stmt->execute();
                $data_rata_corrente = aggiungi_mesi_sicuro($data_rata_corrente, $frequenza_mesi);
                if ($data_rata_corrente === false) {
                    break;
                }
            }
            $insert_stmt->close();
        }
    }
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Modifica il numero totale di rate di un piano
if (isset($_POST['update_piano_scadenza'])) {
    $id_piano = intval($_POST['id_piano'] ?? 0);
    $numero_rate_piano = intval($_POST['numero_rate_piano'] ?? 0);
    if ($numero_rate_piano > 0 && $numero_rate_piano <= 600) {
        $stmt = $conn->prepare("UPDATE voci_spese_scadenza SET numero_rate = ? WHERE id = ? AND utente_id = ?");
        $stmt->bind_param("iii", $numero_rate_piano, $id_piano, $utente_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Segna o toglie PAGATO su una rata a scadenza (data pagamento = oggi)
if (isset($_GET['toggle_rata_scadenza'])) {
    $id_rata = intval($_GET['toggle_rata_scadenza']);
    $data_oggi = date('Y-m-d');
    $stmt = $conn->prepare(
        "UPDATE rate_spese_scadenza
         SET data_pagamento = IF(pagata = 1, NULL, ?),
             pagata = 1 - pagata
         WHERE id = ?
           AND voce_id IN (SELECT id FROM voci_spese_scadenza WHERE utente_id = ?)"
    );
    $stmt->bind_param("sii", $data_oggi, $id_rata, $utente_id);
    $stmt->execute();
    $stmt->close();
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Collega, modifica o rimuove il documento di una rata a scadenza
if (isset($_POST['update_link_rata_scadenza'])) {
    $id_rata = intval($_POST['id_rata']);
    $link_documento = normalizza_link_documento($_POST['link_rata'] ?? '');
    if ($link_documento !== false) {
        $stmt = $conn->prepare(
            "UPDATE rate_spese_scadenza r
             INNER JOIN voci_spese_scadenza v ON v.id = r.voce_id
             SET r.link_documento = ?
             WHERE r.id = ? AND v.utente_id = ?"
        );
        $stmt->bind_param("sii", $link_documento, $id_rata, $utente_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Modifica una rata a scadenza
// - numero della rata e piano di appartenenza: sempre modificabili (anche se pagata)
// - importo e data di scadenza: solo se la rata non è pagata
if (isset($_POST['update_rata_scadenza'])) {
    $id_rata = intval($_POST['id_rata']);
    $numero_rata = intval($_POST['numero_rata'] ?? 0);
    $id_piano_destinazione = intval($_POST['id_piano'] ?? 0);

    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM voci_spese_scadenza WHERE id = ? AND utente_id = ?");
    $stmt->bind_param("ii", $id_piano_destinazione, $utente_id);
    $stmt->execute();
    $piano_valido = intval($stmt->get_result()->fetch_assoc()['n'] ?? 0) === 1;
    $stmt->close();

    if ($piano_valido && $numero_rata > 0 && $numero_rata <= 600) {
        $stmt = $conn->prepare(
            "UPDATE rate_spese_scadenza r
             INNER JOIN voci_spese_scadenza v ON v.id = r.voce_id
             SET r.numero_rata = ?, r.voce_id = ?
             WHERE r.id = ? AND v.utente_id = ?"
        );
        $stmt->bind_param("iiii", $numero_rata, $id_piano_destinazione, $id_rata, $utente_id);
        $stmt->execute();
        $stmt->close();
    }

    if (isset($_POST['importo_rata']) || isset($_POST['data_rata'])) {
        $importo_rata = round(floatval($_POST['importo_rata'] ?? 0), 2);
        $data_rata = data_scadenza_valida($_POST['data_rata'] ?? '');
        if ($importo_rata > 0 && $data_rata !== false) {
            $stmt = $conn->prepare(
                "UPDATE rate_spese_scadenza r
                 INNER JOIN voci_spese_scadenza v ON v.id = r.voce_id
                 SET r.importo = ?, r.data_scadenza = ?
                 WHERE r.id = ? AND v.utente_id = ? AND r.pagata = 0"
            );
            $stmt->bind_param("dsii", $importo_rata, $data_rata, $id_rata, $utente_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// Azione: Elimina una voce a scadenza e tutte le sue rate
if (isset($_GET['delete_voce_scadenza'])) {
    $id_voce = intval($_GET['delete_voce_scadenza']);
    $stmt = $conn->prepare("DELETE FROM voci_spese_scadenza WHERE id = ? AND utente_id = ?");
    $stmt->bind_param("ii", $id_voce, $utente_id);
    $stmt->execute();
    $stmt->close();
    header("Location: piani_scadenza_ultimati.php");
    exit;
}

// ---------------------------------------------------------
// Piani dell'utente (stessa query di index.php), filtrati sotto a solo i Saldati
// ---------------------------------------------------------
$rs_piani_stmt = $conn->prepare(
    "SELECT v.id, v.descrizione, v.numero_rate,
            (SELECT COUNT(*) FROM rate_spese_scadenza r1 WHERE r1.voce_id = v.id) AS rate_inserite,
            (SELECT COALESCE(MAX(r2.numero_rata), 0) FROM rate_spese_scadenza r2 WHERE r2.voce_id = v.id) AS ultimo_numero,
            (SELECT MIN(r3.data_scadenza) FROM rate_spese_scadenza r3 WHERE r3.voce_id = v.id AND r3.pagata = 0) AS prossima_scadenza
     FROM voci_spese_scadenza v
     WHERE v.utente_id = ?
     ORDER BY (rate_inserite = 0) DESC, (prossima_scadenza IS NULL), prossima_scadenza, v.id"
);
$rs_piani_stmt->bind_param("i", $utente_id);
$rs_piani_stmt->execute();
$rs_piani_tutti = $rs_piani_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$rs_piani_stmt->close();

$rs_rate_stmt = $conn->prepare(
    "SELECT r.id, r.voce_id, r.numero_rata, r.importo, r.data_scadenza, r.pagata, r.data_pagamento, r.link_documento
     FROM rate_spese_scadenza r
     INNER JOIN voci_spese_scadenza v ON v.id = r.voce_id
     WHERE v.utente_id = ?
     ORDER BY r.data_scadenza, r.numero_rata"
);
$rs_rate_stmt->bind_param("i", $utente_id);
$rs_rate_stmt->execute();
$rs_rate_per_piano = [];
foreach ($rs_rate_stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $rs_r) {
    $rs_rate_per_piano[intval($rs_r['voce_id'])][] = $rs_r;
}
$rs_rate_stmt->close();

// Solo i piani Saldati, e un elenco "tutti i piani" (per il select di Modifica rata)
$rs_piani = array_values(array_filter($rs_piani_tutti, function ($rs_piano) {
    $rs_totale = $rs_piano['numero_rate'] !== null ? intval($rs_piano['numero_rate']) : 0;
    return intval($rs_piano['rate_inserite']) > 0 && $rs_piano['prossima_scadenza'] === null && ($rs_totale === 0 || intval($rs_piano['rate_inserite']) >= $rs_totale);
}));
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piani ultimati - Budget Familiare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans min-h-screen pb-12">

    <header class="bg-[#008080] text-white py-3 shadow-md sticky top-0 z-40 px-4">
        <div class="max-w-4xl mx-auto flex flex-col gap-3 sm:flex-row sm:justify-between sm:items-center">
            <div class="text-left">
                <h1 class="text-lg font-bold tracking-wide">✅ PIANI ULTIMATI</h1>
                <p class="text-xs opacity-90">Piani a scadenza saldati</p>
            </div>
            <div>
                <a href="index.php" class="bg-white/20 hover:bg-white/30 text-white text-xs font-semibold px-3 py-1.5 rounded-xl border border-white/20 transition">
                    ← Torna al Budget
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 mt-6">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
            <input
                type="search"
                id="ricerca-piani"
                placeholder="Cerca (es. F24, Cedolare, 2024, Nepta)..."
                oninput="const parole = this.value.toLowerCase().trim().split(/\s+/).filter(Boolean); document.querySelectorAll('.gruppo-piano').forEach(function (g) { g.classList.toggle('hidden', !parole.every(function (p) { return g.dataset.nome.includes(p); })); });"
                class="w-full mb-3 px-3 py-1.5 border rounded-xl bg-gray-50 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
            <div class="divide-y divide-gray-100">
                <?php if (count($rs_piani) === 0): ?>
                    <p class="text-xs text-gray-400 py-2">Nessun piano saldato.</p>
                <?php endif; ?>
                <?php foreach ($rs_piani as $rs_piano):
                    $rs_piano_id = intval($rs_piano['id']);
                    $rs_totale = $rs_piano['numero_rate'] !== null ? intval($rs_piano['numero_rate']) : 0;
                    $rs_rate = $rs_rate_per_piano[$rs_piano_id] ?? [];
                ?>
                <div class="gruppo-piano py-2 text-xs" data-id="<?php echo $rs_piano_id; ?>" data-nome="<?php echo htmlspecialchars(mb_strtolower($rs_piano['descrizione']), ENT_QUOTES); ?>">
                    <div class="flex justify-between items-center gap-2">
                        <span class="min-w-0">
                            <button type="button" onclick="apriChiudiPiano(this.closest('.gruppo-piano'))" class="text-left font-bold text-[#FF4500] hover:text-[#A3A33F] transition-colors"><span class="freccia-piano inline-block w-3 text-gray-400">▸</span> <?php echo htmlspecialchars($rs_piano['descrizione']); ?></button>
                            <span class="text-[10px] text-gray-400">
                                · <?php echo intval($rs_piano['rate_inserite']); ?><?php echo $rs_totale > 0 ? '/' . $rs_totale : ''; ?> rate inserite
                            </span>
                            <span class="text-[10px] text-green-600 font-bold">· ✅ Saldato</span>
                        </span>
                        <span class="flex items-center gap-3 shrink-0">
                            <?php if ($rs_totale > 0 && intval($rs_piano['ultimo_numero']) < $rs_totale): ?>
                            <button type="button" onclick="const g = this.closest('.gruppo-piano'); apriChiudiPiano(g, true); g.querySelector('.form-genera-rate').classList.toggle('hidden')" class="text-[#FF4500] font-bold hover:underline">&#9889; Genera</button>
                            <?php endif; ?>
                            <button type="button" onclick="const g = this.closest('.gruppo-piano'); apriChiudiPiano(g, true); g.querySelector('.form-aggiungi-rata').classList.toggle('hidden')" class="text-[#008080] font-bold hover:underline">+ Rata</button>
                            <button type="button" onclick="const g = this.closest('.gruppo-piano'); apriChiudiPiano(g, true); g.querySelector('.form-totale-piano').classList.toggle('hidden')" class="text-gray-600 font-bold hover:underline">N. rate</button>
                            <a href="piani_scadenza_ultimati.php?delete_voce_scadenza=<?php echo $rs_piano_id; ?>" onclick="return confirm('Vuoi eliminare questo piano e TUTTE le sue rate?')" class="text-red-500 font-bold hover:underline">Elimina</a>
                        </span>
                    </div>
                    <div class="contenuto-piano hidden">
                    <?php if ($rs_totale > 0 && intval($rs_piano['ultimo_numero']) < $rs_totale): ?>
                    <form method="POST" class="form-genera-rate hidden mt-1.5 grid grid-cols-2 gap-2 bg-orange-50 p-2 rounded-lg">
                        <input type="hidden" name="id_piano" value="<?php echo $rs_piano_id; ?>">
                        <label class="col-span-2 flex items-center gap-1 text-[10px] text-gray-500">Prossima scadenza (rata <?php echo intval($rs_piano['ultimo_numero']) + 1; ?>/<?php echo $rs_totale; ?>)
                            <input type="date" name="data_prima_rata" required class="flex-1 min-w-0 px-2 py-1 border rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </label>
                        <input type="number" step="0.01" min="0.01" name="importo_rata" placeholder="&euro; importo per rata" required class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-white font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <select name="frequenza_mesi" aria-label="Periodicit&agrave;" class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="1">Mensile</option>
                            <option value="2">Ogni 2 mesi</option>
                            <option value="3" selected>Trimestrale</option>
                            <option value="4">Ogni 4 mesi</option>
                            <option value="6">Semestrale</option>
                            <option value="12">Annuale</option>
                        </select>
                        <button type="submit" name="genera_rate_scadenza" class="col-span-2 bg-[#FF4500] text-white text-xs font-semibold py-1.5 rounded-lg hover:opacity-90 transition">Genera rate mancanti</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" class="form-aggiungi-rata hidden mt-1.5 grid grid-cols-2 gap-2">
                        <input type="hidden" name="id_piano" value="<?php echo $rs_piano_id; ?>">
                        <label class="flex items-center gap-1 text-[10px] text-gray-500">N. rata
                            <input type="number" step="1" min="1" max="600" name="numero_rata" required value="<?php echo intval($rs_piano['ultimo_numero']) + 1; ?>" class="w-full min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </label>
                        <input type="number" step="0.01" min="0.01" name="importo_rata" placeholder="€ importo" required class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <input type="date" name="data_rata" required class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <input type="url" name="link_rata" maxlength="1000" placeholder="Link (facoltativo)" class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" name="add_rata_scadenza" class="col-span-2 bg-gray-800 text-white text-xs font-semibold py-1.5 rounded-lg hover:bg-gray-900 transition">Aggiungi rata</button>
                    </form>
                    <form method="POST" class="form-totale-piano hidden mt-1.5 flex gap-2">
                        <input type="hidden" name="id_piano" value="<?php echo $rs_piano_id; ?>">
                        <input type="number" step="1" min="1" max="600" name="numero_rate_piano" required value="<?php echo $rs_totale > 0 ? $rs_totale : ''; ?>" placeholder="Totale rate del piano" class="flex-1 min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" name="update_piano_scadenza" class="bg-gray-800 text-white text-xs font-semibold px-3 rounded-lg hover:bg-gray-900 transition">Salva</button>
                    </form>
                    <?php if (count($rs_rate) === 0): ?>
                        <p class="pl-2 pt-1 text-[10px] text-gray-400">Nessuna rata inserita: usa "+ Rata".</p>
                    <?php endif; ?>
                    <?php foreach ($rs_rate as $rs_item):
                        $rs_item_pagata = intval($rs_item['pagata']) === 1;
                    ?>
                    <div class="riga-rata-scadenza py-1.5 pl-2">
                        <div class="flex justify-between items-center gap-2">
                            <span class="<?php echo $rs_item_pagata ? 'text-gray-400' : 'text-gray-600'; ?>">
                                <?php if (!empty($rs_item['link_documento'])): ?>
                                    <a href="<?php echo htmlspecialchars($rs_item['link_documento'], ENT_QUOTES); ?>" target="_blank" rel="noopener noreferrer" class="text-[#FF4500] font-medium underline decoration-dotted underline-offset-2 hover:opacity-80">Rata <?php echo intval($rs_item['numero_rata']); ?><?php echo $rs_totale > 0 ? '/' . $rs_totale : ''; ?> · <?php echo date('d/m/Y', strtotime($rs_item['data_scadenza'])); ?> · <?php echo number_format($rs_item['importo'], 2, ',', '.'); ?>€</a>
                                <?php else: ?>
                                    Rata <?php echo intval($rs_item['numero_rata']); ?><?php echo $rs_totale > 0 ? '/' . $rs_totale : ''; ?> · <?php echo date('d/m/Y', strtotime($rs_item['data_scadenza'])); ?> · <?php echo number_format($rs_item['importo'], 2, ',', '.'); ?>€
                                <?php endif; ?>
                                <?php if ($rs_item_pagata && !empty($rs_item['data_pagamento'])): ?>
                                    · pagata il <?php echo date('d/m/Y', strtotime($rs_item['data_pagamento'])); ?>
                                <?php endif; ?>
                            </span>
                            <span class="flex items-center gap-3 shrink-0">
                                <a href="piani_scadenza_ultimati.php?toggle_rata_scadenza=<?php echo intval($rs_item['id']); ?>" onclick="return confirm('<?php echo $rs_item_pagata ? 'Togliere il PAGATO? Importo di nuovo disponibile nel budget.' : 'Segnare come pagata oggi? Importo scalato dal budget del mese corrente.'; ?>')" class="<?php echo $rs_item_pagata ? 'text-gray-500' : 'text-green-600'; ?> font-bold hover:underline"><?php echo $rs_item_pagata ? 'Annulla pagamento' : 'Paga ora'; ?></a>
                                <button type="button" onclick="this.closest('.riga-rata-scadenza').querySelector('.form-link-rata').classList.toggle('hidden')" class="text-[#008080] font-bold hover:underline"><?php echo !empty($rs_item['link_documento']) ? 'Modifica link' : 'Link'; ?></button>
                                <button type="button" onclick="this.closest('.riga-rata-scadenza').querySelector('.form-modifica-rata').classList.toggle('hidden')" class="text-gray-600 font-bold hover:underline">Modifica</button>
                            </span>
                        </div>
                        <form method="POST" class="form-link-rata hidden mt-1.5 flex gap-2">
                            <input type="hidden" name="id_rata" value="<?php echo intval($rs_item['id']); ?>">
                            <input type="url" name="link_rata" maxlength="1000" value="<?php echo htmlspecialchars($rs_item['link_documento'] ?? '', ENT_QUOTES); ?>" placeholder="Incolla il link (vuoto = rimuovi)" class="flex-1 min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <button type="submit" name="update_link_rata_scadenza" class="bg-gray-800 text-white text-xs font-semibold px-3 rounded-lg hover:bg-gray-900 transition">Salva</button>
                        </form>
                        <form method="POST" class="form-modifica-rata hidden mt-1.5 grid grid-cols-2 gap-2">
                            <input type="hidden" name="id_rata" value="<?php echo intval($rs_item['id']); ?>">
                            <label class="flex items-center gap-1 text-[10px] text-gray-500">N. rata
                                <input type="number" step="1" min="1" max="600" name="numero_rata" required value="<?php echo intval($rs_item['numero_rata']); ?>" class="w-full min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </label>
                            <select name="id_piano" aria-label="Piano" class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <?php foreach ($rs_piani_tutti as $rs_opzione): ?>
                                    <option value="<?php echo intval($rs_opzione['id']); ?>" <?php echo intval($rs_opzione['id']) === $rs_piano_id ? 'selected' : ''; ?>><?php echo htmlspecialchars($rs_opzione['descrizione']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$rs_item_pagata): ?>
                                <input type="date" name="data_rata" required value="<?php echo htmlspecialchars($rs_item['data_scadenza'], ENT_QUOTES); ?>" class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <input type="number" step="0.01" min="0.01" name="importo_rata" required value="<?php echo htmlspecialchars($rs_item['importo'], ENT_QUOTES); ?>" class="min-w-0 px-2 py-1 border rounded-lg text-xs bg-gray-50 font-bold text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <?php else: ?>
                                <p class="col-span-2 text-[10px] text-gray-400">Rata pagata: data e importo non modificabili.</p>
                            <?php endif; ?>
                            <button type="submit" name="update_rata_scadenza" class="col-span-2 bg-gray-800 text-white text-xs font-semibold py-1.5 rounded-lg hover:bg-gray-900 transition">Salva</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        // Piani collassabili: lo stato aperto/chiuso viene ricordato nel browser
        function apriChiudiPiano(g, apri) {
            const c = g.querySelector('.contenuto-piano');
            const aperto = apri === true ? true : c.classList.contains('hidden');
            c.classList.toggle('hidden', !aperto);
            g.querySelector('.freccia-piano').textContent = aperto ? '▾' : '▸';
            try {
                let s = JSON.parse(localStorage.getItem('piani_ultimati_aperti') || '[]');
                s = s.filter(function (id) { return id !== g.dataset.id; });
                if (aperto) { s.push(g.dataset.id); }
                localStorage.setItem('piani_ultimati_aperti', JSON.stringify(s));
            } catch (e) {}
        }
        (function () {
            try {
                const s = JSON.parse(localStorage.getItem('piani_ultimati_aperti') || '[]');
                document.querySelectorAll('.gruppo-piano').forEach(function (g) {
                    if (s.includes(g.dataset.id)) { apriChiudiPiano(g, true); }
                });
            } catch (e) {}
        })();
    </script>
</body>
</html>
