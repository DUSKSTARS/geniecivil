<section class="auth-panel mx-auto">
    <div class="eyebrow mb-2">Votre espace de travail</div>
    <h1 class="h2 mb-2">Connexion</h1>
    <p class="text-secondary mb-4">Retrouvez vos chantiers, vos tâches et les notes de terrain.</p>
    <form method="post" action="<?= e(url('login')) ?>" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Adresse courriel</label>
            <input class="form-control" id="email" name="email" type="email" autocomplete="email" required maxlength="255">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mot de passe</label>
            <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Se connecter</button>
    </form>
    <p class="mt-3 text-secondary">Pas encore de compte ? <a href="<?= e(url('register')) ?>">Créer un espace</a></p>
</section>
