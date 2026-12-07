<?php
// Prépare des valeurs sûres pour les indicateurs et le graphique de statut.
$statusLabels = ['preparation' => 'Préparation', 'active' => 'En cours', 'paused' => 'En pause', 'completed' => 'Terminé'];
$projectStatuses = array_count_values(array_column($projects, 'status'));
?>
<header class="page-heading d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="eyebrow">Vue d’ensemble</div>
        <h1 class="display-6 fw-bold mb-1">Bonjour <?= e($_SESSION['user']['name']) ?></h1>
        <p class="text-secondary mb-0">Les informations récentes de votre espace chantier.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('projects')) ?>">Voir les chantiers</a>
</header>
<?php $activeSpecialties = Native\Core\Specialty::labelsFor($_SESSION['user']['specialty_keys'] ?? []); ?>
<section class="section-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h6 mb-2">Domaines de votre espace</h2>
            <?php if ($activeSpecialties): ?>
                <?php foreach ($activeSpecialties as $specialty): ?><span class="badge rounded-pill text-bg-light me-1"><?= e($specialty) ?></span><?php endforeach; ?>
            <?php else: ?>
                <p class="text-secondary mb-0">Aucune spécialité configurée.</p>
            <?php endif; ?>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('specialties')) ?>">Gérer les spécialités</a>
    </div>
</section>
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="metric-card h-100">
            <span class="metric-label">Chantiers</span>
            <strong class="metric-value"><?= e($counts['project_count'] ?? 0) ?></strong>
            <span class="text-secondary">dans votre organisation</span>
        </div>
    </div>
    <div class="col-md-6">
        <div class="metric-card h-100">
            <span class="metric-label">Tâches à suivre</span>
            <strong class="metric-value"><?= e($counts['open_tasks'] ?? 0) ?></strong>
            <a href="<?= e(url('tasks')) ?>">Ouvrir le planning</a>
        </div>
    </div>
</div>
<div class="row g-4">
    <section class="col-lg-8">
        <div class="section-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Chantiers récents</h2>
                <a href="<?= e(url('projects')) ?>">Tout afficher</a>
            </div>
            <?php if (!$projects): ?>
                <p class="text-secondary mb-0">Aucun chantier pour le moment. Créez votre premier chantier.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Chantier</th><th>État</th><th>Tâches</th></tr></thead>
                        <tbody>
                        <?php foreach ($projects as $project): ?>
                            <tr>
                                <td><a class="fw-semibold" href="<?= e(url('project', ['id' => $project['id']])) ?>"><?= e($project['name']) ?></a><div class="small text-secondary"><?= e($project['location']) ?></div></td>
                                <td><span class="badge text-bg-light"><?= e($statusLabels[$project['status']] ?? $project['status']) ?></span></td>
                                <td><?= e($project['task_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <aside class="col-lg-4">
        <div class="section-card mb-4">
            <h2 class="h5">Répartition des chantiers</h2>
            <canvas id="projectChart" aria-label="Graphique des statuts des chantiers"></canvas>
            <script type="application/json" id="projectChartData"><?= json_encode(['labels' => array_values(array_map(fn ($status) => $statusLabels[$status] ?? $status, array_keys($projectStatuses))), 'values' => array_values($projectStatuses)], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
        </div>
        <div class="section-card">
            <h2 class="h5">Activité récente</h2>
            <?php if (!$activities): ?>
                <p class="text-secondary mb-0">Aucune activité enregistrée.</p>
            <?php else: ?>
                <ul class="activity-list">
                    <?php foreach ($activities as $activity): ?>
                        <li><strong><?= e($activity['description']) ?></strong><span><?= e($activity['user_name'] ?? 'Système') ?> · <?= e(date('d/m/Y H:i', strtotime($activity['created_at']))) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </aside>
</div>
