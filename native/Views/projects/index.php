<?php
// Définit les libellés lisibles des statuts stockés par l'application.
$statusLabels = ['preparation' => 'Préparation', 'active' => 'En cours', 'paused' => 'En pause', 'completed' => 'Terminé'];
?>
<header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><div class="eyebrow">Organisation</div><h1 class="display-6 fw-bold mb-0">Mes chantiers</h1></div>
</header>
<div class="row g-4">
    <section class="<?= is_manager() ? 'col-lg-7' : 'col-12' ?>">
        <?php if (!$projects): ?>
            <div class="section-card text-secondary">Aucun chantier n’a encore été ajouté.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($projects as $project): ?>
                    <div class="col-md-6">
                        <article class="project-card h-100">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="badge text-bg-light"><?= e($statusLabels[$project['status']] ?? $project['status']) ?></span>
                                <?php if ($project['reference']): ?><span class="small text-secondary"><?= e($project['reference']) ?></span><?php endif; ?>
                            </div>
                            <h2 class="h5 mt-3"><a href="<?= e(url('project', ['id' => $project['id']])) ?>"><?= e($project['name']) ?></a></h2>
                            <p class="text-secondary mb-3"><?= e($project['location']) ?></p>
                            <?php foreach (Native\Core\Specialty::labelsFor($projectSpecialties[$project['id']] ?? []) as $specialty): ?>
                                <span class="badge rounded-pill text-bg-light me-1 mb-2"><?= e($specialty) ?></span>
                            <?php endforeach; ?>
                            <div class="small text-secondary"><?= e($project['task_count']) ?> tâche(s) · Client : <?= e($project['client_name'] ?: 'Non précisé') ?></div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php if (is_manager()): ?>
        <aside class="col-lg-5">
            <form method="post" action="<?= e(url('projects')) ?>" class="section-card">
                <?= csrf_field() ?>
                <h2 class="h5 mb-3">Créer un chantier</h2>
                <?php if (!$availableSpecialties): ?>
                    <div class="alert alert-warning">Activez au moins une spécialité avant de créer un chantier. <a href="<?= e(url('specialties')) ?>">Configurer les spécialités</a>.</div>
                <?php else: ?>
                    <fieldset class="mb-3">
                        <legend class="form-label">Domaines concernés *</legend>
                        <?php foreach ($availableSpecialties as $key => $label): ?>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="specialties[]" value="<?= e($key) ?>">
                                <span class="form-check-label"><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <p class="form-text mb-0">Sélectionnez une ou plusieurs spécialités pour ce chantier.</p>
                    </fieldset>
                <?php endif; ?>
                <div class="mb-3"><label class="form-label" for="name">Nom *</label><input class="form-control" id="name" name="name" required maxlength="180"></div>
                <div class="mb-3"><label class="form-label" for="reference">Référence</label><input class="form-control" id="reference" name="reference" maxlength="80"></div>
                <div class="mb-3"><label class="form-label" for="location">Localisation *</label><input class="form-control" id="location" name="location" required maxlength="180"></div>
                <div class="mb-3"><label class="form-label" for="client_name">Maître d’ouvrage / client</label><input class="form-control" id="client_name" name="client_name" maxlength="180"></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label" for="starts_at">Début</label><input class="form-control" id="starts_at" name="starts_at" type="date"></div>
                    <div class="col-6 mb-3"><label class="form-label" for="ends_at">Fin prévue</label><input class="form-control" id="ends_at" name="ends_at" type="date"></div>
                </div>
                <div class="mb-3"><label class="form-label" for="status">État</label><select class="form-select" id="status" name="status"><option value="preparation">Préparation</option><option value="active">En cours</option><option value="paused">En pause</option><option value="completed">Terminé</option></select></div>
                <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="5000"></textarea></div>
                <div class="mb-3"><label class="form-label" for="budget">Budget estimé</label><input class="form-control" id="budget" name="budget" type="number" min="0" step="0.01"></div>
                <button class="btn btn-primary" type="submit" <?= !$availableSpecialties ? 'disabled' : '' ?>>Créer le chantier</button>
            </form>
        </aside>
    <?php endif; ?>
</div>
