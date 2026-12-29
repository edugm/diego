<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
$db = adminStart();
adminRequireLogin();

$requestedPage = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);
if ($requestedPage === false) {
    http_response_code(400);
    exit("Página no válida.");
}

$pageSize = 20;
$total = (int) $db
    ->query("SELECT COUNT(*) FROM contact_requests")
    ->fetchColumn();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($requestedPage, $totalPages);
$query = $db->prepare(
    "SELECT class_name, level, preferred_day, time_slot, created_at
     FROM contact_requests ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
);
$query->bindValue(1, $pageSize, PDO::PARAM_INT);
$query->bindValue(2, ($page - 1) * $pageSize, PDO::PARAM_INT);
$query->execute();
$contacts = $query->fetchAll(PDO::FETCH_ASSOC);
$weekdays = [
    1 => "lunes",
    2 => "martes",
    3 => "miércoles",
    4 => "jueves",
    5 => "viernes",
    6 => "sábado",
    7 => "domingo",
];

adminHeader("Contactos");
?>
<div class="page-heading">
    <div><p class="eyebrow">Formulario de contacto</p><h1>Contactos</h1></div>
</div>
<?php if (!$contacts): ?>
    <div class="card empty"><h2>Todavía no hay solicitudes</h2></div>
<?php else: ?>
    <p class="hint contacts-scroll-hint">Desliza horizontalmente para ver toda la tabla.</p>
    <div class="contacts-table-wrap" role="region" aria-label="Tabla de contactos" tabindex="0">
        <table class="contacts-table">
            <thead>
                <tr>
                    <th scope="col">Clase</th>
                    <th scope="col">Nivel</th>
                    <th scope="col">Día elegido</th>
                    <th scope="col">Franja</th>
                    <th scope="col">Recibida</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contacts as $contact): ?>
                    <?php
                    $day = "—";
                    if ($contact["preferred_day"] !== null) {
                        $date = new DateTimeImmutable(
                            $contact["preferred_day"],
                        );
                        $day =
                            $weekdays[(int) $date->format("N")] .
                            " " .
                            $date->format("Y-m-d");
                    }
                    ?>
                    <tr>
                        <td><?= h($contact["class_name"] ?? "—") ?></td>
                        <td><?= h($contact["level"] ?? "—") ?></td>
                        <td><?= h($day) ?></td>
                        <td><?= h($contact["time_slot"] ?? "—") ?></td>
                        <td><?= h($contact["created_at"]) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Paginación de contactos">
            <?php if ($page > 1): ?>
                <a class="button secondary" href="?page=<?= $page -
                    1 ?>">Anterior</a>
            <?php endif; ?>
            <span>Página <?= $page ?> de <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a class="button secondary" href="?page=<?= $page +
                    1 ?>">Siguiente</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php adminFooter(); ?>
