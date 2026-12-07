<?php
$roleLabels = ['owner' => 'Propriétaire', 'admin' => 'Administrateur', 'member' => 'Membre', 'viewer' => 'Observateur'];
$formatDuration = static function ($duration): string {
    $seconds = max(0, (int) round((float) $duration));
    return intdiv($seconds, 60) . ':' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
};
$messageDate = static function (string $date): string {
    return date('d/m/Y à H:i', strtotime($date));
};
?>
<header class="mb-4">
    <div class="eyebrow">Collaboration sécurisée</div>
    <h1 class="display-6 fw-bold mb-1">Discussions</h1>
    <p class="text-secondary mb-0">Échangez des messages texte, vocaux, des photos et des PDF avec les collaborateurs de votre espace.</p>
</header>

<div class="row g-4">
    <aside class="col-lg-4">
        <section class="section-card h-100">
            <h2 class="h5">Collaborateurs</h2>
            <?php if (!$contacts): ?><p class="text-secondary mb-0">Aucun autre collaborateur n’est encore inscrit dans cet espace.</p><?php endif; ?>
            <?php foreach ($contacts as $contact): ?>
                <a class="chat-contact <?= $selectedPeer && (int) $selectedPeer['id'] === (int) $contact['id'] ? 'is-active' : '' ?>" href="<?= e(url('chat', ['with' => $contact['id']])) ?>">
                    <span class="chat-contact-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($contact['name'], 0, 1))) ?></span>
                    <span class="chat-contact-details">
                        <strong><?= e($contact['name']) ?></strong>
                        <small><?= e($roleLabels[$contact['role']] ?? $contact['role']) ?></small>
                    </span>
                    <?php if (!empty($unreadCounts[(int) $contact['id']])): ?><span class="badge rounded-pill text-bg-primary"><?= e($unreadCounts[(int) $contact['id']]) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </section>
    </aside>

    <section class="col-lg-8">
        <div class="section-card chat-panel">
            <?php if (!$selectedPeer): ?>
                <div class="chat-empty">
                    <h2 class="h5">Choisissez une discussion</h2>
                    <p class="text-secondary mb-0">Sélectionnez un collaborateur pour consulter l’échange ou lui envoyer un message.</p>
                </div>
            <?php else: ?>
                <div class="chat-heading">
                    <span class="chat-contact-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($selectedPeer['name'], 0, 1))) ?></span>
                    <div><h2 class="h5 mb-0"><?= e($selectedPeer['name']) ?></h2><span class="small text-secondary"><?= e($roleLabels[$selectedPeer['role']] ?? $selectedPeer['role']) ?></span></div>
                </div>
                <div class="chat-messages" data-chat-messages data-peer-id="<?= e($selectedPeer['id']) ?>" data-current-user-id="<?= e($currentUserId) ?>" data-chat-poll-url="<?= e(url('chat', ['with' => $selectedPeer['id'], 'poll' => 1])) ?>" aria-live="polite">
                    <?php if (!$messages): ?><p class="chat-no-messages text-secondary">Aucun message. Démarrez la discussion.</p><?php endif; ?>
                    <?php foreach ($messages as $message): ?>
                        <?php $isOwnMessage = (int) $message['sender_id'] === $currentUserId; ?>
                        <article class="chat-message <?= $isOwnMessage ? 'is-own' : '' ?>" data-message-id="<?= e($message['id']) ?>">
                            <div class="chat-bubble">
                                <?php if ($message['message_type'] === 'audio'): ?>
                                    <div class="chat-audio-label">Message vocal · <?= e($formatDuration($message['audio_duration'])) ?></div>
                                    <audio controls preload="metadata" src="<?= e(url('chat', ['audio' => $message['id']])) ?>">Votre navigateur ne prend pas en charge la lecture audio.</audio>
                                <?php elseif ($message['message_type'] === 'image'): ?>
                                    <a class="chat-image-link" href="<?= e(url('chat', ['attachment' => $message['id']])) ?>" target="_blank" rel="noopener">
                                        <img class="chat-image-attachment" src="<?= e(url('chat', ['attachment' => $message['id']])) ?>" alt="<?= e($message['attachment_name'] ?: 'Photo partagée') ?>" loading="lazy">
                                    </a>
                                    <?php if ($message['message_content']): ?><p class="chat-message-text chat-attachment-caption mb-0"><?= nl2br(e($message['message_content'])) ?></p><?php endif; ?>
                                <?php elseif ($message['message_type'] === 'pdf'): ?>
                                    <a class="chat-document-link" href="<?= e(url('chat', ['attachment' => $message['id']])) ?>" target="_blank" rel="noopener">
                                        <span aria-hidden="true">PDF</span> <?= e($message['attachment_name'] ?: 'Document PDF') ?>
                                    </a>
                                    <?php if ($message['message_content']): ?><p class="chat-message-text chat-attachment-caption mb-0"><?= nl2br(e($message['message_content'])) ?></p><?php endif; ?>
                                <?php else: ?>
                                    <p class="chat-message-text mb-0"><?= nl2br(e($message['message_content'])) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="chat-message-meta">
                                <span><?= e($message['sender_name']) ?> · <?= e($messageDate($message['created_at'])) ?></span>
                                <?php if ($isOwnMessage): ?><span class="chat-read-status"><?= $message['is_read'] ? 'Lu' : 'Envoyé' ?></span><?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($canSend): ?>
                    <form class="chat-composer" method="post" action="<?= e(url('chat', ['with' => $selectedPeer['id']])) ?>" enctype="multipart/form-data" data-chat-form data-peer-id="<?= e($selectedPeer['id']) ?>">
                        <?= csrf_field() ?>
                        <label class="visually-hidden" for="message_content">Message texte</label>
                        <textarea class="form-control" id="message_content" name="message_content" rows="2" maxlength="4000" placeholder="Écrire un message…"></textarea>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-outline-primary chat-record-button" type="button" data-record-button aria-label="Maintenir pour enregistrer un message vocal" title="Maintenir pour enregistrer">
                                    <span aria-hidden="true">●</span> Maintenir pour parler
                                </button>
                                <span class="small text-secondary" data-record-status aria-live="polite"></span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <label class="btn btn-outline-secondary mb-0" for="attachment_file">Joindre une photo ou un PDF</label>
                                <button class="btn btn-primary" type="submit" data-send-button>Envoyer</button>
                            </div>
                        </div>
                        <input class="visually-hidden" type="file" id="audio_file" name="audio_file" accept="audio/webm,audio/ogg,audio/mp4,audio/mpeg">
                        <input class="visually-hidden" type="file" id="attachment_file" name="attachment_file" accept="image/jpeg,image/png,image/webp,application/pdf">
                        <input type="hidden" name="audio_duration" value="" data-audio-duration>
                        <div class="chat-audio-preview mt-3" data-audio-preview hidden>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <audio controls preload="metadata" data-preview-player></audio>
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-discard-audio>Supprimer l’enregistrement</button>
                            </div>
                        </div>
                        <div class="chat-attachment-preview mt-3" data-attachment-preview hidden>
                            <img class="chat-image-attachment" alt="Aperçu de la photo" data-attachment-image hidden>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="chat-document-link" data-attachment-name></span>
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-discard-attachment>Retirer la pièce jointe</button>
                            </div>
                        </div>
                    </form>
                    <p class="small text-secondary mt-2 mb-0">Envoyez un texte, un vocal ou une photo/PDF avec une légende facultative. Notes vocales et fichiers : maximum 10 Mo.</p>
                <?php else: ?>
                    <div class="alert alert-info mt-3 mb-0">Votre rôle permet de consulter les discussions, mais pas d’envoyer des messages.</div>
                <?php endif; ?>
                <div class="small text-secondary mt-2" data-chat-connection-status aria-live="polite"></div>
            <?php endif; ?>
        </div>
    </section>
</div>
