<section class="auth-panel mx-auto">
    <div class="eyebrow mb-2">Démarrer un espace</div>
    <h1 class="h2 mb-2">Créer votre compte</h1>
    <p class="text-secondary mb-4">Un espace peut représenter un ingénieur indépendant ou une entreprise.</p>
    <form method="post" action="<?= e(url('register')) ?>" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="name">Votre nom</label>
            <input class="form-control" id="name" name="name" autocomplete="name" required maxlength="120">
        </div>
        <div class="mb-3">
            <label class="form-label" for="organization_name">Nom de l’espace ou de l’entreprise</label>
            <input class="form-control" id="organization_name" name="organization_name" required maxlength="160">
        </div>
        <div class="mb-3">
            <label class="form-label" for="organization_type">Type d’espace</label>
            <select class="form-select" id="organization_type" name="organization_type" required>
                <option value="independent">Ingénieur indépendant</option>
                <option value="company">Entreprise ou bureau d’études</option>
            </select>
        </div>
        <fieldset class="mb-3">
            <legend class="form-label">Spécialités de votre espace</legend>
            <p class="form-text">Vous pourrez ajuster cette sélection plus tard.</p>
            <div class="row g-2">
                <?php foreach ($specialties as $key => $label): ?>
                    <div class="col-md-6">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="specialties[]" value="<?= e($key) ?>" required>
                            <span class="form-check-label"><?= e($label) ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="mb-3">
            <label class="form-label" for="email">Adresse courriel</label>
            <input class="form-control" id="email" name="email" type="email" autocomplete="email" required maxlength="255">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mot de passe (10 caractères minimum)</label>
            <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required minlength="10">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirmer le mot de passe</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="10">
        </div>
        <button class="btn btn-primary w-100" type="submit">Créer mon espace</button>
    </form>
    <p class="mt-3 text-secondary">Déjà inscrit ? <a href="<?= e(url('login')) ?>">Se connecter</a></p>
</section>
