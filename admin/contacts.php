<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
$db = adminStart();
adminRequireLogin();

$contacts = $db
    ->query(
        "SELECT name, email, class_name, level, preferred_day, time_slot, created_at
     FROM contact_requests ORDER BY created_at DESC, id DESC",
    )
    ->fetchAll(PDO::FETCH_ASSOC);

adminHeader("Contactos");
?>
<div class="page-heading">
    <div><p class="eyebrow">Formulario de contacto</p><h1>Contactos</h1></div>
</div>
<?php if (!$contacts): ?>
    <div class="card empty"><h2>Todavía no hay solicitudes</h2></div>
<?php else: ?>
    <div class="article-list">
        <?php foreach ($contacts as $contact): ?>
            <article class="card">
                <dl class="contact-details">
                    <div><dt>Nombre</dt><dd><?= h(
                        $contact["name"] !== "" ? $contact["name"] : "—",
                    ) ?></dd></div>
                    <div><dt>Email</dt><dd><?= h(
                        $contact["email"],
                    ) ?></dd></div>
                    <div><dt>Clase</dt><dd><?= h(
                        $contact["class_name"] ?? "—",
                    ) ?></dd></div>
                    <div><dt>Nivel</dt><dd><?= h(
                        $contact["level"] ?? "—",
                    ) ?></dd></div>
                    <div><dt>Día elegido</dt><dd><?= h(
                        $contact["preferred_day"] ?? "—",
                    ) ?></dd></div>
                    <div><dt>Franja</dt><dd><?= h(
                        $contact["time_slot"] ?? "—",
                    ) ?></dd></div>
                    <div><dt>Recibida</dt><dd><?= h(
                        $contact["created_at"],
                    ) ?></dd></div>
                </dl>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php adminFooter(); ?>
