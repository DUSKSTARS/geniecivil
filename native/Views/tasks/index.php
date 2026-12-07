<?php
// Associe un texte lisible aux statuts et priorités de l'application.
$statusLabels = ['todo' => 'À faire', 'in_progress' => 'En cours', 'done' => 'Terminée'];
$priorityLabels = ['low' => 'Basse', 'normal' => 'Normale', 'high' => 'Haute'];
$roleLabels = ['owner' => 'Propriétaire', 'admin' => 'Administrateur', 'member' => 'Membre', 'viewer' => 'Observateur'];
?>
<header class="mb-4"><div class="eyebrow">Planification</div><h1 class="display-6 fw-bold mb-1">Tâches et rappels</h1><p class="text-secondary mb-0">Suivez les opérations prévues et leurs échéances.</p></header>
<div class="row g-4">
    <section class="<?= can_edit() ? 'col-lg-7' : 'col-12' ?>">
        <div class="section-card">
            <h2 class="h5 mb-3">Planning</h2>
            <?php if (!$tasks): ?><p class="text-secondary mb-0">Aucune tâche enregistrée.</p><?php endif; ?>
            <?php foreach ($tasks as $task): ?>
                <article class="task-row d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="me-auto"><div class="eyebrow"><?= e($task['project_name']) ?></div><strong><?= e($task['title']) ?></strong><div class="small text-secondary"><?= e($task['description'] ?: 'Aucune description') ?> · <?= e($task['assignee_name'] ?: 'Non assignée') ?></div><div class="small mt-1">Priorité : <?= e($priorityLabels[$task['priority']] ?? $task['priority']) ?><?= $task['due_at'] ? ' · Échéance : ' . e(date('d/m/Y', strtotime($task['due_at']))) : '' ?></div></div>
                    <div class="text-end">
                        <span class="badge text-bg-light"><?= e($statusLabels[$task['status']] ?? $task['status']) ?></span>
                        <?php if (can_edit()): ?>
                            <form method="post" action="<?= e(url('tasks')) ?>" class="d-flex gap-2 mt-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="task_status">
                                <input type="hidden" name="task_id" value="<?= e($task['id']) ?>">
                                <select class="form-select form-select-sm" name="status" aria-label="Nouveau statut">
                                    <?php foreach ($statusLabels as $value => $label): ?><option value="<?= e($value) ?>" <?= $task['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-primary" type="submit">Mettre à jour</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php if (can_edit()): ?>
        <aside class="col-lg-5">
            <form method="post" action="<?= e(url('tasks')) ?>" class="section-card">
                <?= csrf_field() ?>
                <h2 class="h5 mb-3">Ajouter une tâche</h2>
                <div class="mb-3"><label class="form-label" for="project_id">Chantier *</label><select class="form-select" id="project_id" name="project_id" required><option value="">Choisir…</option><?php foreach ($projects as $project): ?><option value="<?= e($project['id']) ?>"><?= e($project['name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label" for="title">Titre *</label><input class="form-control" id="title" name="title" maxlength="180" required></div>
                <div class="mb-3"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="2" maxlength="5000"></textarea></div>
                <div class="mb-3"><label class="form-label" for="assignee_id">Attribuer à un membre de l’équipe</label><select class="form-select" id="assignee_id" name="assignee_id"><option value="">Non assignée</option><?php foreach ($members as $member): ?><option value="<?= e($member['id']) ?>"><?= e($member['name']) ?> · <?= e($roleLabels[$member['role']] ?? $member['role']) ?></option><?php endforeach; ?></select><div class="form-text">Les collaborateurs de votre organisation sont disponibles. Les comptes « membre » peuvent aussi créer et attribuer des tâches.</div></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label" for="priority">Priorité</label><select class="form-select" id="priority" name="priority"><option value="low">Basse</option><option value="normal" selected>Normale</option><option value="high">Haute</option></select></div>
                    <div class="col-6 mb-3"><label class="form-label" for="status">Statut</label><select class="form-select" id="status" name="status"><option value="todo">À faire</option><option value="in_progress">En cours</option><option value="done">Terminée</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label" for="due_at">Échéance</label><input class="form-control" id="due_at" name="due_at" type="date"></div>
                <button class="btn btn-primary" type="submit">Enregistrer la tâche</button>
            </form>
        </aside>
    <?php endif; ?>
</div>
