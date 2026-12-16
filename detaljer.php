<?php
require_once "includes/config.php";
require_once "includes/functions.php";

$arendeId = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

$arendeStatement = $pdo->prepare(
    "SELECT arenden.*, kunder.namn AS kund_namn,
            kunder.kontaktuppgifter
     FROM arenden
     LEFT JOIN kunder ON arenden.kund_id = kunder.id
     WHERE arenden.id = ?"
);

$arendeStatement->execute([$arendeId]);
$arende = $arendeStatement->fetch();

$anteckningStatement = $pdo->prepare(
    "SELECT anteckning, datum
     FROM arbetsanteckningar
     WHERE arende_id = ?
     ORDER BY datum DESC"
);
$anteckningStatement->execute([$arendeId]);
$anteckningar = $anteckningStatement->fetchAll();

$komponentStatement = $pdo->prepare(
    "SELECT komponent, atgard
     FROM komponenter
     WHERE arende_id = ?
     ORDER BY id DESC"
);
$komponentStatement->execute([$arendeId]);
$komponenter = $komponentStatement->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["anteckning"]) && trim($_POST["anteckning"]) !== "") {
    $newAnteckning = $pdo->prepare(
        "INSERT INTO arbetsanteckningar (arende_id, anteckning, datum)
         VALUES (?, ?, NOW())"
    );
    $newAnteckning->execute([
        $arendeId,
        trim($_POST["anteckning"])
    ]);
    }

    if (
        isset($_POST["komponent"])
        && trim($_POST["komponent"]) !== ""
    ) {
        $newKomponent = $pdo->prepare(
            "INSERT INTO komponenter (arende_id, komponent, atgard)
            VALUES (?, ?, ?)"
        );

        $newKomponent->execute([
            $arendeId,
            trim($_POST["komponent"]),
            $_POST["atgard"]
        ]);
    }

    $kundStatement = $pdo->prepare(
        "UPDATE kunder
         SET namn = ?, kontaktuppgifter = ?
         WHERE id = ?"
    );

    $kundStatement->execute([
        $_POST["kund_namn"],
        $_POST["kontakt"],
        $arende["kund_id"]
    ]);

    $arendeStatement = $pdo->prepare(
        "UPDATE arenden
         SET produkt_marke = ?,
             produkt_modell = ?,
             serienummer = ?,
             arendetyp = ?,
             problem = ?,
             status = ?,
             mottagningsdatum = ?,
             utlamningsdatum = ?
         WHERE id = ?"
    );

    $arendeStatement->execute([
        $_POST["produktmarke"],
        $_POST["modell"],
        $_POST["serienummer"],
        $_POST["typ_av_arende"],
        $_POST["problem"],
        $_POST["status"],
        $_POST["mottagningsdatum"],
        $_POST["utlamningsdatum"] ?: null,
        $arendeId
    ]);

    header("Location: detaljer.php?id=" . $arendeId);
    exit;
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Mottagningssystem - Ärendedetaljer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <link rel="stylesheet" href="styles/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container my-4">
        <nav class="navbar navbar-light bg-light rounded px-3 mb-4 border">
            <a class="navbar-brand fw-bold" href="index.php">IT-SUPPORT</a>
        </nav>

        <?php if ($arende === false): ?>
            <div class="alert alert-danger">Arendet hittades inte.</div>
        <?php else: ?>
            <div class="border rounded bg-white p-4">
                <h1 class="h4 fw-bold mb-4">
                    Ärendedetaljer - <?= htmlspecialchars($arende["arendenummer"], ENT_QUOTES, "UTF-8") ?>
                </h1>

                <form action="detaljer.php?id=<?= (int) $arendeId ?>" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="kund_namn" class="form-label fw-bold small">Kundens namn</label>
                            <input
                                type="text"
                                class="form-control"
                                id="kund_namn"
                                name="kund_namn"
                                value="<?= htmlspecialchars($arende["kund_namn"], ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="kontakt" class="form-label fw-bold small">Telefon / e-post</label>
                            <input
                                type="text"
                                class="form-control"
                                id="kontakt"
                                name="kontakt"
                                value="<?= htmlspecialchars($arende["kontaktuppgifter"], ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="produktmarke" class="form-label fw-bold small">Produktmärke</label>
                            <input
                                type="text"
                                class="form-control"
                                id="produktmarke"
                                name="produktmarke"
                                value="<?= htmlspecialchars($arende["produkt_marke"], ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="modell" class="form-label fw-bold small">Modell</label>
                            <input
                                type="text"
                                class="form-control"
                                id="modell"
                                name="modell"
                                value="<?= htmlspecialchars($arende["produkt_modell"], ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="serienummer" class="form-label fw-bold small">Serienummer</label>
                            <input
                                type="text"
                                class="form-control"
                                id="serienummer"
                                name="serienummer"
                                value="<?= htmlspecialchars($arende["serienummer"], ENT_QUOTES, "UTF-8") ?>"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="mottagningsdatum" class="form-label fw-bold small">Mottagningsdatum</label>
                            <input
                                type="date"
                                class="form-control"
                                id="mottagningsdatum"
                                name="mottagningsdatum"
                                value="<?= htmlspecialchars($arende["mottagningsdatum"], ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="utlamningsdatum" class="form-label fw-bold small">Utlämningsdatum</label>
                            <input type="date" class="form-control" id="utlamningsdatum"
                                name="utlamningsdatum"
                                value="<?= htmlspecialchars($arende["utlamningsdatum"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="typ_av_arende" class="form-label fw-bold small">Typ av ärende</label>
                            <select class="form-select" id="typ_av_arende" name="typ_av_arende" required>
                                <option value="felsokning" <?= $arende["arendetyp"] === "felsokning" ? "selected" : "" ?>>Felsökning</option>
                                <option value="reparation" <?= $arende["arendetyp"] === "reparation" ? "selected" : "" ?>>Reparation</option>
                                <option value="uppgradering" <?= $arende["arendetyp"] === "uppgradering" ? "selected" : "" ?>>Uppgradering</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="status" class="form-label fw-bold small">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Mottagen" <?= $arende["status"] === "Mottagen" ? "selected" : "" ?>>Mottagen</option>
                                <option value="Under arbete" <?= $arende["status"] === "Under arbete" ? "selected" : "" ?>>Under arbete</option>
                                <option value="Väntar på delar" <?= $arende["status"] === "Väntar på delar" ? "selected" : "" ?>>Väntar på delar</option>
                                <option value="Klar för avhämtning" <?= $arende["status"] === "Klar för avhämtning" ? "selected" : "" ?>>Klar för avhämtning</option>
                                <option value="Levererad" <?= $arende["status"] === "Levererad" ? "selected" : "" ?>>Levererad</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="problem" class="form-label fw-bold small">Problem / önskemål</label>
                            <textarea
                                class="form-control"
                                id="problem"
                                name="problem"
                                rows="4"
                                required
                            ><?= htmlspecialchars($arende["problem"], ENT_QUOTES, "UTF-8") ?></textarea>
                        </div>
                        <div class="col-12">
                            <label for="anteckning" class="form-label fw-bold small">
                                Ny arbetsanteckning
                            </label>
                            <textarea
                                class="form-control"
                                id="anteckning"
                                name="anteckning"
                                rows="4"
                            ></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="komponent" class="form-label fw-bold small">
                                Komponent
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="komponent"
                                name="komponent"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="atgard" class="form-label fw-bold small">
                                Åtgärd
                            </label>
                            <select class="form-select" id="atgard" name="atgard">
                                <option value="Bytt">Bytt</option>
                                <option value="Uppgraderad">Uppgraderad</option>
                                <option value="Reparerad">Reparerad</option>
                                <option value="Kontrollerad">Kontrollerad</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="index.php" class="btn btn-light border px-4">Tillbaka</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Spara ändringar</button>
                    </div>
                </form>
                <div class="border-top mt-4 pt-4">
                    <h2 class="h5 fw-bold mb-3">Tidigare arbetsanteckningar</h2>

                    <?php if (empty($anteckningar)): ?>
                        <p class="text-muted mb-0">Inga arbetsanteckningar ännu.</p>
                    <?php else: ?>
                        <?php foreach ($anteckningar as $anteckning): ?>
                            <div class="border rounded p-3 mb-3 bg-light">
                                <div class="small text-muted fw-bold mb-2">
                                    <?= date("Y-m-d H:i", strtotime($anteckning["datum"])) ?>
                                </div>
                                <div>
                                    <?= nl2br(htmlspecialchars(
                                        $anteckning["anteckning"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        <div class="border-top mt-4 pt-4">
            <h2 class="h5 fw-bold mb-3">Registrerade komponenter</h2>

            <?php if (empty($komponenter)): ?>
                <p class="text-muted mb-0">Inga komponenter har registrerats.</p>
            <?php else: ?>
                <?php foreach ($komponenter as $komponent): ?>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <strong>
                            <?= htmlspecialchars(
                                $komponent["komponent"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </strong>
                        —
                        <?= htmlspecialchars(
                            $komponent["atgard"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>