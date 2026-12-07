<header class="mb-4">
    <div class="eyebrow">Compte personnel</div>
    <h1 class="display-6 fw-bold mb-1">Mon compte</h1>
    <p class="text-secondary mb-0">Votre adresse courriel sert à vous connecter. Vous pouvez la modifier ainsi que votre mot de passe.</p>
</header>
<form method="post" action="<?= e(url('account')) ?>" class="section-card" style="max-width: 640px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="email">Adresse courriel de connexion *</label>
        <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="255" autocomplete="email" required>
    </div>
    <hr>
    <div class="mb-3">
        <label class="form-label" for="current_password">Mot de passe actuel *</label>
        <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="new_password">Nouveau mot de passe</label>
        <input class="form-control" id="new_password" name="new_password" type="password" minlength="10" autocomplete="new-password">
        <div class="form-text">Laissez vide pour ne pas le modifier. 10 caractères minimum.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">Confirmer le nouveau mot de passe</label>
        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="10" autocomplete="new-password">
    </div>
    <button class="btn btn-primary" type="submit">Enregistrer mes identifiants</button>
</form>
