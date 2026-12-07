<header class="mb-4"><div class="eyebrow">Collaboration</div><h1 class="display-6 fw-bold mb-1">Équipe</h1><p class="text-secondary mb-0">Chaque collaborateur dispose de son propre compte. Ses droits dépendent du rôle attribué : consultation, contribution ou gestion de l’espace.</p></header>
<div class="row g-4">
    <section class="<?= is_manager() ? 'col-lg-7' : 'col-12' ?>">
        <div class="section-card">
            <h2 class="h5 mb-3">Membres de l’espace</h2>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Nom</th><th>Courriel</th><th>Rôle</th><th>Depuis</th><th>Discussion</th></tr></thead>
                <tbody><?php foreach ($members as $member): ?><tr><td><?= e($member['name']) ?></td><td><?= e($member['email']) ?></td><td><span class="badge text-bg-light"><?= e($member['role']) ?></span></td><td><?= e(date('d/m/Y', strtotime($member['created_at']))) ?></td><td><?php if ((int) $member['id'] !== $currentUserId): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('chat', ['with' => $member['id']])) ?>">Ouvrir<?php if (!empty($unreadCounts[(int) $member['id']])): ?> <span class="badge text-bg-primary"><?= e($unreadCounts[(int) $member['id']]) ?></span><?php endif; ?></a><?php else: ?><span class="text-secondary small">Vous</span><?php endif; ?></td></tr><?php endforeach; ?></tbody>
            </table></div>
        </div>
    </section>
    <?php if (is_manager()): ?>
        <aside class="col-lg-5">
            <form method="post" action="<?= e(url('team')) ?>" class="section-card">
                <?= csrf_field() ?>
                <h2 class="h5 mb-3">Ajouter un collaborateur</h2>
                <div class="mb-3"><label class="form-label" for="name">Nom *</label><input class="form-control" id="name" name="name" maxlength="120" required></div>
                <div class="mb-3"><label class="form-label" for="email">Courriel *</label><input class="form-control" id="email" name="email" type="email" maxlength="255" required></div>
                <div class="mb-3"><label class="form-label" for="role">Rôle *</label><select class="form-select" id="role" name="role"><option value="member">Membre — contribuer aux tâches et observations</option><option value="viewer">Observateur — consulter uniquement</option><option value="admin">Administrateur — gérer l’espace</option></select></div>
                <p class="form-text">Un mot de passe provisoire aléatoire sera généré et envoyé à cette adresse avec le rôle attribué. Le compte n’aura que les droits associés à ce rôle.</p>
                <button class="btn btn-primary" type="submit">Créer le compte</button>
            </form>
        </aside>
    <?php endif; ?>
</div>
