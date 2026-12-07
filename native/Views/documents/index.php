<header class="mb-4"><div class="eyebrow">Fichiers partagés</div><h1 class="display-6 fw-bold mb-1">Documents</h1><p class="text-secondary mb-0">Les fichiers sont stockés hors du dossier public.</p></header>
<div class="row g-4">
    <section class="<?= can_edit() ? 'col-lg-7' : 'col-12' ?>">
        <div class="section-card">
            <h2 class="h5 mb-3">Fichiers de l’organisation</h2>
            <?php if (!$documents): ?><p class="text-secondary mb-0">Aucun document enregistré.</p><?php else: ?>
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th>Nom</th><th>Chantier</th><th>Ajouté par</th><th>Taille</th></tr></thead>
                    <tbody><?php foreach ($documents as $document): ?><tr>
                        <td><a href="<?= e(url('documents', ['download' => $document['id']])) ?>"><?= e($document['original_name']) ?></a><div class="small text-secondary"><?= e($document['mime_type']) ?></div></td>
                        <td><?= e($document['project_name'] ?: 'Général') ?></td>
                        <td><?= e($document['uploader_name']) ?></td>
                        <td><?= e(number_format((int) $document['size'] / 1024, 0, ',', ' ')) ?> Ko</td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </section>
    <?php if (can_edit()): ?>
        <aside class="col-lg-5">
            <form method="post" action="<?= e(url('documents')) ?>" enctype="multipart/form-data" class="section-card">
                <?= csrf_field() ?>
                <h2 class="h5 mb-3">Déposer un document</h2>
                <div class="mb-3"><label class="form-label" for="file">Fichier (10 Mo maximum)</label><input class="form-control" id="file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx" required></div>
                <div class="mb-3"><label class="form-label" for="project_id">Chantier lié</label><select class="form-select" id="project_id" name="project_id"><option value="">Document général</option><?php foreach ($projects as $project): ?><option value="<?= e($project['id']) ?>"><?= e($project['name']) ?></option><?php endforeach; ?></select></div>
                <p class="form-text">Formats acceptés : PDF, JPEG, PNG, DOCX et XLSX.</p>
                <button class="btn btn-primary" type="submit">Déposer</button>
            </form>
        </aside>
    <?php endif; ?>
</div>
