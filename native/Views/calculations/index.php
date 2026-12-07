<?php
$savedMetrics = $viewCalculation['result'] ?? [];
$savedInputs = $viewCalculation['inputs'] ?? [];
$formatMetric = static function (array $metric): string {
    return number_format((float) $metric['value'], (int) $metric['decimals'], ',', ' ');
};
?>
<header class="mb-4">
    <div class="eyebrow">Calculs de construction · Maçonnerie et béton</div>
    <h1 class="display-6 fw-bold mb-1">Quantités prévisionnelles</h1>
    <p class="text-secondary mb-0">Estimez les matériaux, enregistrez le résultat dans votre espace et imprimez une fiche PDF.</p>
</header>

<?php if ($viewCalculation): ?>
    <section class="section-card calculation-sheet mb-4" aria-labelledby="saved-calculation-title">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="eyebrow"><?= e($viewCalculation['result']['type_label'] ?? $viewCalculation['work_type']) ?></div>
                <h2 class="h3 mb-1" id="saved-calculation-title"><?= e($viewCalculation['title']) ?></h2>
                <p class="small text-secondary mb-0">
                    <?= e($viewCalculation['project_name'] ?: 'Calcul général') ?> ·
                    <?= e($viewCalculation['author_name']) ?> ·
                    <?= e(date('d/m/Y H:i', strtotime($viewCalculation['created_at']))) ?>
                </p>
            </div>
            <div class="calculation-actions d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" type="button" data-share-url="<?= e(url('calculations', ['view' => $viewCalculation['id']])) ?>">Partager</button>
                <button class="btn btn-primary" type="button" onclick="window.print()">Imprimer / PDF</button>
            </div>
        </div>
        <div class="row g-3 mt-2">
            <?php foreach ($savedMetrics as $metric): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="metric-card h-100">
                        <span class="metric-label"><?= e($metric['label']) ?></span>
                        <strong class="metric-value"><?= e($formatMetric($metric)) ?> <span class="fs-6"><?= e($metric['unit']) ?></span></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <details class="mt-4">
            <summary class="fw-semibold">Paramètres utilisés</summary>
            <dl class="row mt-3 mb-0 small">
                <?php foreach ($savedInputs as $key => $value): ?>
                    <?php if ($key !== 'work_type'): ?>
                        <dt class="col-sm-6"><?= e(ucfirst(str_replace('_', ' ', (string) $key))) ?></dt>
                        <dd class="col-sm-6"><?= e($value) ?></dd>
                    <?php endif; ?>
                <?php endforeach; ?>
            </dl>
        </details>
        <p class="calculation-disclaimer mt-4 mb-0">
            Estimation indicative : les dosages et rendements sont des hypothèses simplifiées. Vérifiez les dimensions, les prescriptions locales,
            les caractéristiques des matériaux et les pertes réelles avec un professionnel. Ce calcul ne constitue pas un dimensionnement structurel.
        </p>
    </section>
<?php endif; ?>

<div class="row g-4">
    <section class="col-lg-7">
        <form method="post" action="<?= e(url('calculations')) ?>" class="section-card" id="constructionCalculator" data-live-calculator>
            <?= csrf_field() ?>
            <h2 class="h5">Nouveau calcul</h2>
            <?php if (!$canSave): ?>
                <div class="alert alert-info">Votre rôle permet de consulter les calculs partagés, mais pas d’en enregistrer.</div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="title">Nom du calcul</label>
                    <input class="form-control" id="title" name="title" maxlength="180" required <?= $canSave ? '' : 'disabled' ?>>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="work_type">Ouvrage</label>
                    <select class="form-select" id="work_type" name="work_type" required <?= $canSave ? '' : 'disabled' ?>>
                        <?php foreach ($types as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $key === 'masonry' ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="project_id">Chantier associé (facultatif)</label>
                    <select class="form-select" id="project_id" name="project_id" <?= $canSave ? '' : 'disabled' ?>>
                        <option value="">Aucun chantier</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= e($project['id']) ?>" <?= (int) $selectedProjectId === (int) $project['id'] ? 'selected' : '' ?>><?= e($project['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 calculator-fields" data-calculator-type="masonry">
                    <div class="row g-3">
                        <div class="col-sm-6"><label class="form-label" for="length">Longueur du mur (m)</label><input class="form-control calc-input" id="length" name="length" type="number" min="0.01" max="1000" step="0.01" value="10" required></div>
                        <div class="col-sm-6"><label class="form-label" for="height">Hauteur du mur (m)</label><input class="form-control calc-input" id="height" name="height" type="number" min="0.01" max="1000" step="0.01" value="2.5" required></div>
                        <div class="col-sm-6"><label class="form-label" for="openings">Surface totale des ouvertures (m²)</label><input class="form-control calc-input" id="openings" name="openings" type="number" min="0" step="0.01" value="0"></div>
                        <div class="col-sm-6"><label class="form-label" for="unit_length_cm">Longueur de l’élément (cm)</label><input class="form-control calc-input" id="unit_length_cm" name="unit_length_cm" type="number" min="1" max="100" step="0.1" value="20"></div>
                        <div class="col-sm-6"><label class="form-label" for="unit_height_cm">Hauteur de l’élément (cm)</label><input class="form-control calc-input" id="unit_height_cm" name="unit_height_cm" type="number" min="1" max="100" step="0.1" value="10"></div>
                        <div class="col-sm-6"><label class="form-label" for="unit_depth_cm">Épaisseur du mur / élément (cm)</label><input class="form-control calc-input" id="unit_depth_cm" name="unit_depth_cm" type="number" min="1" max="200" step="0.1" value="15"></div>
                        <div class="col-sm-6"><label class="form-label" for="joint_cm">Épaisseur du joint (cm)</label><input class="form-control calc-input" id="joint_cm" name="joint_cm" type="number" min="0" max="5" step="0.1" value="1"></div>
                    </div>
                </div>

                <div class="col-12 calculator-fields d-none" data-calculator-type="concrete">
                    <div class="row g-3">
                        <div class="col-sm-6"><label class="form-label" for="concrete-length">Longueur (m)</label><input class="form-control calc-input" id="concrete-length" name="length" type="number" min="0.01" max="1000" step="0.01" value="5" disabled></div>
                        <div class="col-sm-6"><label class="form-label" for="width">Largeur (m)</label><input class="form-control calc-input" id="width" name="width" type="number" min="0.01" max="1000" step="0.01" value="0.3" disabled></div>
                        <div class="col-sm-6"><label class="form-label" for="concrete-height">Épaisseur / hauteur (m)</label><input class="form-control calc-input" id="concrete-height" name="height" type="number" min="0.01" max="1000" step="0.01" value="0.5" disabled></div>
                        <div class="col-sm-6"><label class="form-label" for="quantity">Nombre d’éléments</label><input class="form-control calc-input" id="quantity" name="quantity" type="number" min="1" max="100000" step="1" value="1" required disabled></div>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">Pour une dalle, indiquez longueur × largeur × épaisseur. Pour une fondation, un poteau ou une poutre, indiquez ses dimensions et le nombre d’éléments.</p>
                </div>

                <div class="col-sm-6">
                    <label class="form-label" for="waste_pct">Marge de pertes (%)</label>
                    <input class="form-control calc-input" id="waste_pct" name="waste_pct" type="number" min="0" max="30" step="1" value="5" required <?= $canSave ? '' : 'disabled' ?>>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="dosage">Dosage ciment (kg/m³)</label>
                    <input class="form-control calc-input" id="dosage" name="dosage" type="number" min="150" max="500" step="10" value="350" required <?= $canSave ? '' : 'disabled' ?>>
                </div>
            </div>
            <div class="section-card calculator-preview mt-4" aria-live="polite">
                <div class="eyebrow">Estimation en temps réel</div>
                <div id="calculatorResult" class="mt-2">Saisissez des dimensions valides pour afficher les quantités.</div>
            </div>
            <p class="calculation-disclaimer mt-3">Hypothèses indicatives : dosage béton par défaut de 350 kg/m³, sable 0,4 m³ et gravier 0,8 m³ par m³ de béton. Un sac de ciment représente 50 kg.</p>
            <button class="btn btn-primary" type="submit" <?= $canSave ? '' : 'disabled' ?>>Enregistrer et partager avec l’équipe</button>
        </form>
    </section>

    <aside class="col-lg-5">
        <div class="section-card">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <h2 class="h5">Calculs précédents<?= $selectedProjectId ? ' du chantier' : '' ?></h2>
                <?php if ($selectedProjectId): ?><a class="small" href="<?= e(url('calculations')) ?>">Tous</a><?php endif; ?>
            </div>
            <?php if (!$history): ?><p class="text-secondary mb-0">Aucun calcul enregistré pour le moment.</p><?php endif; ?>
            <?php foreach ($history as $calculation): ?>
                <article class="calculation-history-row">
                    <a class="fw-semibold text-decoration-none" href="<?= e(url('calculations', ['view' => $calculation['id']])) ?>"><?= e($calculation['title']) ?></a>
                    <div class="small text-secondary"><?= e($calculation['work_type']) ?><?= $calculation['project_name'] ? ' · ' . e($calculation['project_name']) : '' ?></div>
                    <div class="small text-secondary"><?= e($calculation['author_name']) ?> · <?= e(date('d/m/Y', strtotime($calculation['created_at']))) ?></div>
                </article>
            <?php endforeach; ?>
        </div>
    </aside>
</div>
