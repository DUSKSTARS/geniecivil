<?php
// Fournit un libellé humain aux statuts de tâche.
$taskStatusLabels = ['todo' => 'À faire', 'in_progress' => 'En cours', 'done' => 'Terminée'];
?>
<a class="text-decoration-none" href="<?= e(url('projects')) ?>">&larr; Retour aux chantiers</a>
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 my-3">
    <div><div class="eyebrow"><?= e($project['reference'] ?: 'Chantier') ?> · <?= e($project['location']) ?></div><h1 class="display-6 fw-bold mb-1"><?= e($project['name']) ?></h1><p class="text-secondary mb-2"><?= e($project['description'] ?: 'Aucune description renseignée.') ?></p><?php foreach ($specialties as $label): ?><span class="badge rounded-pill text-bg-light me-1"><?= e($label) ?></span><?php endforeach; ?></div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-primary" href="<?= e(url('calculations', ['project_id' => $project['id']])) ?>">Calculs du chantier</a>
        <a class="btn btn-outline-primary" href="<?= e(url('documents')) ?>">Documents du chantier</a>
    </div>
</header>
<div class="row g-4">
    <section class="col-lg-7">
        <div class="section-card mb-4">
            <h2 class="h5">Carnet de chantier</h2>
            <?php if (can_edit()): ?>
                <form method="post" action="<?= e(url('project', ['id' => $project['id']])) ?>" enctype="multipart/form-data" class="row g-2 mb-4">
                    <?= csrf_field() ?>
                    <div class="col-md-4"><label class="form-label" for="entry_date">Date</label><input class="form-control" id="entry_date" name="entry_date" type="date" value="<?= e(date('Y-m-d')) ?>" required></div>
                    <div class="col-md-8"><label class="form-label" for="title">Titre</label><input class="form-control" id="title" name="title" required maxlength="180"></div>
                    <div class="col-md-6"><label class="form-label" for="weather">Météo (facultatif)</label><input class="form-control" id="weather" name="weather" maxlength="100"></div>
                    <div class="col-md-6"><label class="form-label" for="photo">Photo (JPEG, PNG ou WebP, max. 5 Mo)</label><input class="form-control" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"></div>
                    <div class="col-12"><label class="form-label" for="content">Observation</label><textarea class="form-control" id="content" name="content" rows="3" required maxlength="5000"></textarea></div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Ajouter au carnet</button></div>
                </form>
            <?php endif; ?>
            <?php if (!$entries): ?><p class="text-secondary mb-0">Aucune observation enregistrée.</p><?php endif; ?>
            <?php foreach ($entries as $entry): ?>
                <article class="timeline-item">
                    <div class="d-flex justify-content-between gap-3"><h3 class="h6 mb-1"><?= e($entry['title']) ?></h3><time class="small text-secondary"><?= e(date('d/m/Y', strtotime($entry['entry_date']))) ?></time></div>
                    <div class="small text-secondary mb-2"><?= e($entry['author_name']) ?><?= $entry['weather'] ? ' · ' . e($entry['weather']) : '' ?></div>
                    <p class="mb-0"><?= nl2br(e($entry['content'])) ?></p>
                    <?php if ($entry['photo_path']): ?><p class="small mt-2 mb-0">Photo enregistrée dans le stockage privé.</p><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <aside class="col-lg-5">
        <div class="section-card mb-4">
            <h2 class="h5">Tâches</h2>
            <?php if (!$tasks): ?><p class="text-secondary mb-0">Aucune tâche liée à ce chantier.</p><?php endif; ?>
            <?php foreach ($tasks as $task): ?>
                <div class="task-row"><strong><?= e($task['title']) ?></strong><span class="small text-secondary"><?= e($taskStatusLabels[$task['status']] ?? $task['status']) ?><?= $task['due_at'] ? ' · ' . e(date('d/m/Y', strtotime($task['due_at']))) : '' ?></span><div class="small text-secondary"><?= e($task['assignee_name'] ?: 'Non assignée') ?></div></div>
            <?php endforeach; ?>
            <a class="btn btn-sm btn-outline-primary mt-3" href="<?= e(url('tasks')) ?>">Gérer les tâches</a>
        </div>
        <div class="section-card">
            <h2 class="h5">Collaborateurs du chantier</h2>
            <?php foreach ($members as $member): ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= e($member['name']) ?></span><span class="small text-secondary"><?= e($member['project_role']) ?></span></div><?php endforeach; ?>
        </div>
    </aside>
</div>
