<?php foreach (tomar_avisos() as $aviso): ?>
<div class="aviso aviso-<?= e($aviso['tipo']) ?>" role="<?= $aviso['tipo'] === 'error' ? 'alert' : 'status' ?>">
    <i class="ph ph-<?= $aviso['tipo'] === 'error' ? 'warning-circle' : ($aviso['tipo'] === 'info' ? 'info' : 'check-circle') ?>" aria-hidden="true"></i>
    <p><?= $aviso['mensaje'] ?></p>
    <button type="button" class="aviso-cerrar" data-cerrar-aviso><span class="visualmente-oculto">Cerrar aviso</span><i class="ph ph-x" aria-hidden="true"></i></button>
</div>
<?php endforeach; ?>
