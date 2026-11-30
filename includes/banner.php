<?php
// Bloque oscuro con el título de la página y el gif. La vista rellena $banner antes de incluirlo:
// id, rotulo, titulo, texto (opcional), datos (opcional: [[número, texto], ...]) y accion (opcional: [href, texto]).
$esc = fn($texto) => htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
?>
<section class="banner page-banner" aria-labelledby="<?= $esc($banner['id']) ?>">
    <div>
        <p class="eyebrow"><?= $esc($banner['rotulo']) ?></p>
        <h1 class="page-title" id="<?= $esc($banner['id']) ?>"><?= $esc($banner['titulo']) ?></h1>
        <?php if (!empty($banner['texto'])): ?>
            <p class="lead-text"><?= $esc($banner['texto']) ?></p>
        <?php endif; ?>
        <?php if (!empty($banner['datos'])): ?>
            <div class="banner-stats">
                <?php foreach ($banner['datos'] as [$numero, $etiqueta]): ?>
                    <span><strong><?= (int)$numero ?></strong> <?= $esc($etiqueta) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($banner['accion'])): ?>
            <a class="btn btn-gold mt-4" href="<?= $esc($banner['accion'][0]) ?>"><?= $esc($banner['accion'][1]) ?></a>
        <?php endif; ?>
    </div>
    <img class="banner-gif" src="../assets/media/bookverse.gif" alt="" width="640" height="480">
</section>
