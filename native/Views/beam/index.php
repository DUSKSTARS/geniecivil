<header class="mb-4"><div class="eyebrow">Outil pédagogique</div><h1 class="display-6 fw-bold mb-1">Aide illustrative — poutre</h1><p class="text-secondary mb-0">Exemple très simplifié pour illustrer une relation mathématique.</p></header>
<div class="alert alert-warning" role="alert"><strong>Ne pas utiliser pour dimensionner ou valider un ouvrage.</strong> Le résultat n’est pas un calcul structurel et ne tient compte ni des normes, ni des matériaux, ni des combinaisons de charge. Toute décision doit être vérifiée par un ingénieur structure compétent.</div>
<div class="row g-4">
    <section class="col-lg-6">
        <form method="post" action="<?= e(url('beam')) ?>" class="section-card">
            <?= csrf_field() ?>
            <h2 class="h5">Paramètres de l’exemple</h2>
            <div class="mb-3"><label class="form-label" for="span">Portée (m)</label><input class="form-control" id="span" name="span" type="number" min="0.01" max="100" step="0.01" required></div>
            <div class="mb-3"><label class="form-label" for="load">Charge répartie (kN/m)</label><input class="form-control" id="load" name="load" type="number" min="0" max="10000" step="0.01" required></div>
            <button class="btn btn-primary" type="submit">Afficher l’exemple</button>
        </form>
    </section>
    <aside class="col-lg-6">
        <div class="section-card h-100">
            <h2 class="h5">Résultat illustratif</h2>
            <?php if ($result): ?>
                <p>Pour une poutre simplement appuyée sous charge uniformément répartie, la relation pédagogique utilisée est :</p>
                <p class="formula">M = q × L² / 8</p>
                <p>Avec L = <?= e(number_format((float) $result['span'], 2, ',', ' ')) ?> m et q = <?= e(number_format((float) $result['load'], 2, ',', ' ')) ?> kN/m.</p>
                <p class="h4">M = <?= e(number_format((float) $result['moment'], 2, ',', ' ')) ?> kN·m</p>
                <p class="small text-secondary mb-0">Cette valeur n’est pas une vérification de résistance ni une recommandation de ferraillage.</p>
            <?php else: ?>
                <p class="text-secondary">Saisissez des valeurs pour afficher le résultat mathématique indicatif.</p>
            <?php endif; ?>
        </div>
    </aside>
</div>
