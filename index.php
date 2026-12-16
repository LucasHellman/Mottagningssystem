<?php
require_once "includes/config.php";
require_once "includes/functions.php";

$arenden = $pdo->query(
    "SELECT arenden.id, arenden.arendenummer, arenden.produkt_marke,
            arenden.produkt_modell, arenden.status, arenden.mottagningsdatum,
            kunder.namn AS kund_namn
     FROM arenden
     LEFT JOIN kunder ON arenden.kund_id = kunder.id
     ORDER BY arenden.id DESC"
)->fetchAll();

$statusCounts = $pdo->query(
    "SELECT status, COUNT(*) AS antal
     FROM arenden
     GROUP BY status"
)->fetchAll();

$aktuellaCount = 0;
$underArbeteCount = 0;
$vantarPaDelarCount = 0;
$klarCount = 0;

foreach ($statusCounts as $row) {
    if ($row["status"] === "Under arbete") {
        $underArbeteCount = (int) $row["antal"];
    }

    if ($row["status"] === "Väntar på delar") {
        $vantarPaDelarCount = (int) $row["antal"];
    }

    if ($row["status"] === "Klar för avhämtning") {
        $klarCount = (int) $row["antal"];
    }

    if ($row["status"] !== "Levererad") {
        $aktuellaCount += (int) $row["antal"];
    }
}

?>

<!DOCTYPE html>
<html>
<head>
<title>Mottagningssystem</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="utf-8">
<link rel="stylesheet" href="styles/style.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</head>

<body>

<div class="container my-4">
        

        <nav class="navbar navbar-expand-lg navbar-light bg-light rounded px-3 mb-4 border">
            <a class="navbar-brand fw-bold" href="index.php">IT-SUPPORT</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active fw-bold bg-primary text-white rounded px-3 me-2" href="index.php">Översikt</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 me-2" href="nyttarenden.php">Nytt ärende</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 me-2" href="arkiv.php">Arkiv</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link px-3 border rounded bg-white" href="personal.php">Personal</a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 fw-bold">Ärendeöversikt</h1>
            <a href="nyttarenden.php" class="btn btn-secondary">＋ Skapa nytt ärende</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="p-3 border bg-light rounded text-center">
                    <h2 class="h4 fw-bold mb-0"><?= $aktuellaCount ?></h2>
                    <small class="text-muted">Aktuella ärenden</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 border bg-light rounded text-center">
                    <h2 class="h4 fw-bold mb-0"><?= $underArbeteCount ?></h2>
                    <small class="text-muted">Under arbete</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 border bg-light rounded text-center">
                    <h2 class="h4 fw-bold mb-0"><?= $vantarPaDelarCount ?></h2>
                    <small class="text-muted">Väntar på delar</small>
                </div>
            </div>

            <div class="col-md-3">
                <div class="p-3 border bg-light rounded text-center">
                    <h2 class="h4 fw-bold mb-0"><?= $klarCount ?></h2>
                    <small class="text-muted">Klara för avhämtning</small>
                </div>
            </div>
        </div>


        <div class="mb-4">
            <input id="sokArende" type="text" class="form-control" placeholder="Sök ärende:">
        </div>

        <div class="table-responsive border rounded bg-white">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ÄRENDENUMMER</th>
                        <th>KUND</th>
                        <th>PRODUKT</th>
                        <th>STATUS</th>
                        <th>MOTTAGET</th>
                        <th class="text-end">ÅTGÄRD</th>
                    </tr>
                </thead>
                <tbody id="arendeLista">
                    <?php if (empty($arenden)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Inga ärenden ännu.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($arenden as $arende): ?>
                                <tr>
                                    <td class="fw-bold">
                                        <?= htmlspecialchars($arende["arendenummer"] ?? "", ENT_QUOTES, "UTF-8") ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($arende["kund_namn"] ?? "Okänd kund", ENT_QUOTES, "UTF-8") ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(trim(($arende["produkt_marke"] ?? "") . " " . ($arende["produkt_modell"] ?? "")), ENT_QUOTES, "UTF-8") ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = "bg-secondary";

                                        if ($arende["status"] === "Mottagen") {
                                            $statusClass = "bg-primary";
                                        }

                                        if ($arende["status"] === "Under arbete") {
                                            $statusClass = "bg-warning text-dark";
                                        }

                                        if ($arende["status"] === "Väntar på delar") {
                                            $statusClass = "bg-danger";
                                        }

                                        if ($arende["status"] === "Klar för avhämtning") {
                                            $statusClass = "bg-success";
                                        }

                                        if ($arende["status"] === "Levererad") {
                                            $statusClass = "bg-dark";
                                        }
                                        ?>

                                        <span class="badge <?= $statusClass ?>">
                                            <?= htmlspecialchars($arende["status"] ?? "", ENT_QUOTES, "UTF-8") ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= !empty($arende["mottagningsdatum"]) ? date("d.m.Y", strtotime($arende["mottagningsdatum"])) : "" ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="detaljer.php?id=<?= (int) $arende["id"] ?>" class="btn btn-sm btn-outline-secondary">Öppna</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script>
            const search = document.getElementById("sokArende");

            search.addEventListener("input", function () {
                const term = search.value.toLowerCase();

                document.querySelectorAll("#arendeLista tr").forEach(function (row) {
                    row.hidden = !row.textContent.toLowerCase().includes(term);
                });
            });
    </script>

</body>

</html> 
