<header class="page-heading mb-4">
    <div class="eyebrow">Configuration de l’espace</div>
    <h1 class="display-6 fw-bold mb-1">Spécialités</h1>
    <p class="text-secondary mb-0">Choisissez les domaines couverts par votre organisation. Les chantiers pourront ensuite en sélectionner un ou plusieurs.</p>
</header>
<form method="post" action="<?= e(url('specialties')) ?>" class="section-card">
    <?= csrf_field() ?>
    <div class="row g-3">
        <?php foreach ($specialties as $key => $label): ?>
            <div class="col-md-6">
                <label class="form-check specialty-option h-100">
                    <input class="form-check-input" type="checkbox" name="specialties[]" value="<?= e($key) ?>"
                        <?= in_array($key, $selectedSpecialties, true) ? 'checked' : '' ?>
                        <?= !$canManage ? 'disabled' : '' ?>>
                    <span class="form-check-label fw-semibold"><?= e($label) ?></span>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($canManage): ?>
        <button class="btn btn-primary mt-4" type="submit">Enregistrer les spécialités</button>
    <?php else: ?>
        <p class="form-text mt-3 mb-0">Seuls les propriétaires et administrateurs peuvent modifier cette sélection.</p>
    <?php endif; ?>
</form>
