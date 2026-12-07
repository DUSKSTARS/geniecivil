<?php
// Place les vues transversales du tableau de bord dans l'espace natif.
namespace Native\Controllers;

// Importe PDO, l'audit et la vérification du périmètre organisationnel.
use Native\Core\Activity;
use Native\Core\Database;
use Native\Core\CollaboratorMailer;
use Native\Core\Organization;
use Native\Core\Specialty;

// Gère le tableau de bord, l'équipe, les discussions, les documents et les outils de travail.
final class WorkspaceController
{
    // Traite une action POST ou distribue l'affichage demandé.
    public function handle(string $page): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $this->handlePost($page);
            return;
        }

        switch ($page) {
            case 'dashboard':
                $this->dashboard();
                return;
            case 'tasks':
                $this->tasks();
                return;
            case 'team':
                $this->team();
                return;
            case 'chat':
                $this->chat();
                return;
            case 'account':
                $this->account();
                return;
            case 'specialties':
                $this->specialties();
                return;
            case 'beam':
                $this->beam();
                return;
            case 'documents':
                $this->documents();
                return;
            default:
                redirect('dashboard');
        }
    }

    // Oriente chaque formulaire vers son action métier explicite.
    private function handlePost(string $page): void
    {
        switch ($page) {
            case 'tasks':
                if (($_POST['action'] ?? '') === 'task_status') {
                    $this->updateTaskStatus();
                    return;
                }
                $this->saveTask();
                return;
            case 'team':
                $this->addMember();
                return;
            case 'chat':
                $this->sendChatMessage();
                return;
            case 'account':
                $this->updateAccount();
                return;
            case 'specialties':
                $this->saveSpecialties();
                return;
            case 'beam':
                $this->calculateBeam();
                return;
            case 'documents':
                $this->uploadDocument();
                return;
            default:
                redirect('dashboard');
        }
    }

    // Charge les indicateurs utiles et les dernières activités de l'organisation.
    private function dashboard(): void
    {
        $database = Database::connection();
        $organizationId = (int) $_SESSION['user']['organization_id'];

        $projects = $database->prepare(
            'SELECT p.*, COUNT(DISTINCT t.id) AS task_count FROM projects p
             LEFT JOIN tasks t ON t.project_id = p.id WHERE p.organization_id = :organization_id
             GROUP BY p.id ORDER BY p.updated_at DESC LIMIT 6'
        );
        $projects->execute(['organization_id' => $organizationId]);

        $counts = $database->prepare(
            'SELECT COUNT(DISTINCT p.id) AS project_count,
                    SUM(CASE WHEN t.status <> "done" THEN 1 ELSE 0 END) AS open_tasks
             FROM projects p LEFT JOIN tasks t ON t.project_id = p.id
             WHERE p.organization_id = :organization_id'
        );
        $counts->execute(['organization_id' => $organizationId]);

        $activities = $database->prepare(
            'SELECT a.*, u.name AS user_name, p.name AS project_name
             FROM activities a LEFT JOIN users u ON u.id = a.user_id
             LEFT JOIN projects p ON p.id = a.project_id
             WHERE p.organization_id = :project_organization_id OR (a.project_id IS NULL AND u.organization_id = :user_organization_id)
             ORDER BY a.created_at DESC LIMIT 8'
        );
        $activities->execute([
            'project_organization_id' => $organizationId,
            'user_organization_id' => $organizationId,
        ]);

        render('dashboard', [
            'pageTitle' => 'Tableau de bord',
            'projects' => $projects->fetchAll(),
            'counts' => $counts->fetch() ?: ['project_count' => 0, 'open_tasks' => 0],
            'activities' => $activities->fetchAll(),
        ]);
    }

    // Affiche les tâches de l'organisation et les chantiers disponibles.
    private function tasks(): void
    {
        $database = Database::connection();
        $organizationId = (int) $_SESSION['user']['organization_id'];
        $query = $database->prepare(
            'SELECT t.*, p.name AS project_name, u.name AS assignee_name
             FROM tasks t JOIN projects p ON p.id = t.project_id
             LEFT JOIN users u ON u.id = t.assignee_id
             WHERE p.organization_id = :organization_id
             ORDER BY t.status = "done", t.due_at IS NULL, t.due_at, t.id DESC'
        );
        $query->execute(['organization_id' => $organizationId]);
        $projects = $database->prepare('SELECT id, name FROM projects WHERE organization_id = :organization_id ORDER BY name');
        $projects->execute(['organization_id' => $organizationId]);
        $members = $database->prepare('SELECT id, name, role FROM users WHERE organization_id = :organization_id ORDER BY name');
        $members->execute(['organization_id' => $organizationId]);

        render('tasks/index', [
            'pageTitle' => 'Tâches et rappels',
            'tasks' => $query->fetchAll(),
            'projects' => $projects->fetchAll(),
            'members' => $members->fetchAll(),
        ]);
    }

    // Crée une tâche et journalise son ajout à l'équipe.
    private function saveTask(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de modifier les tâches.');
        }
        $projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT);
        $project = $projectId ? Organization::project((int) $projectId) : null;
        if (!$project) {
            flash('danger', 'Sélectionnez un chantier valide.');
            redirect('tasks');
        }

        $status = (string) ($_POST['status'] ?? 'todo');
        $priority = (string) ($_POST['priority'] ?? 'normal');
        if (!in_array($status, ['todo', 'in_progress', 'done'], true) ||
            !in_array($priority, ['low', 'normal', 'high'], true)) {
            flash('danger', 'Le statut ou la priorité de la tâche est invalide.');
            redirect('tasks');
        }

        $assigneeValue = $_POST['assignee_id'] ?? '';
        if (!\is_string($assigneeValue) && !\is_int($assigneeValue)) {
            flash('danger', 'Le responsable sélectionné est invalide.');
            redirect('tasks');
        }
        $assigneeId = null;
        if ((string) $assigneeValue !== '') {
            $validatedAssigneeId = filter_var($assigneeValue, FILTER_VALIDATE_INT);
            if ($validatedAssigneeId === false || $validatedAssigneeId < 1) {
                flash('danger', 'Le responsable sélectionné est invalide.');
                redirect('tasks');
            }
            $assigneeId = (int) $validatedAssigneeId;
        }
        if ($assigneeId) {
            $memberCheck = Database::connection()->prepare(
                'SELECT id FROM users WHERE id = :user_id AND organization_id = :organization_id'
            );
            $memberCheck->execute([
                'user_id' => $assigneeId,
                'organization_id' => (int) $_SESSION['user']['organization_id'],
            ]);
            if (!$memberCheck->fetch()) {
                flash('danger', 'Le responsable choisi ne fait pas partie de votre organisation.');
                redirect('tasks');
            }
        }

        $dueAt = trim((string) ($_POST['due_at'] ?? ''));
        if ($dueAt !== '' && !$this->isValidDate($dueAt)) {
            flash('danger', 'La date d’échéance est invalide.');
            redirect('tasks');
        }
        $title = required_string('title', 180);
        $insert = Database::connection()->prepare(
            'INSERT INTO tasks (project_id, assignee_id, created_by, title, description, status, priority, due_at)
             VALUES (:project_id, :assignee_id, :created_by, :title, :description, :status, :priority, :due_at)'
        );
        $insert->execute([
            'project_id' => (int) $projectId,
            'assignee_id' => $assigneeId,
            'created_by' => (int) $_SESSION['user']['id'],
            'title' => $title,
            'description' => optional_string('description', 5000),
            'status' => $status,
            'priority' => $priority,
            'due_at' => $dueAt ?: null,
        ]);
        Activity::record((int) $_SESSION['user']['id'], (int) $projectId, 'task.created', 'Tâche créée : ' . $title);
        flash('success', 'La tâche a été créée.');
        redirect('tasks');
    }

    // Modifie le statut d'une tâche après contrôle de son chantier et du rôle.
    private function updateTaskStatus(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de modifier les tâches.');
        }
        $taskId = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        if (!$taskId || !in_array($status, ['todo', 'in_progress', 'done'], true)) {
            flash('danger', 'La tâche ou son statut est invalide.');
            redirect('tasks');
        }
        $update = Database::connection()->prepare(
            'UPDATE tasks t JOIN projects p ON p.id = t.project_id
             SET t.status = :status
             WHERE t.id = :task_id AND p.organization_id = :organization_id'
        );
        $update->execute([
            'status' => $status,
            'task_id' => (int) $taskId,
            'organization_id' => (int) $_SESSION['user']['organization_id'],
        ]);
        if ($update->rowCount() === 0) {
            flash('warning', 'Aucune modification effectuée; vérifiez la tâche sélectionnée.');
            redirect('tasks');
        }
        Activity::record((int) $_SESSION['user']['id'], null, 'task.status_updated', 'Statut de tâche mis à jour.');
        flash('success', 'Le statut de la tâche a été mis à jour.');
        redirect('tasks');
    }

    // Affiche l'équipe avec les rôles disponibles dans l'organisation.
    private function team(): void
    {
        $query = Database::connection()->prepare(
            'SELECT id, name, email, role, created_at FROM users WHERE organization_id = :organization_id ORDER BY name'
        );
        $organizationId = (int) $_SESSION['user']['organization_id'];
        $query->execute(['organization_id' => $organizationId]);
        $unreadQuery = Database::connection()->prepare(
            'SELECT sender_id, COUNT(*) AS unread_count FROM messages
             WHERE organization_id = :organization_id AND receiver_id = :receiver_id AND is_read = 0
             GROUP BY sender_id'
        );
        $unreadQuery->execute([
            'organization_id' => $organizationId,
            'receiver_id' => (int) $_SESSION['user']['id'],
        ]);
        $unreadCounts = [];
        foreach ($unreadQuery->fetchAll() as $row) {
            $unreadCounts[(int) $row['sender_id']] = (int) $row['unread_count'];
        }
        render('team/index', [
            'pageTitle' => 'Équipe',
            'members' => $query->fetchAll(),
            'currentUserId' => (int) $_SESSION['user']['id'],
            'unreadCounts' => $unreadCounts,
        ]);
    }

    // Affiche une conversation privée entre deux membres du même espace.
    private function chat(): void
    {
        if (isset($_GET['audio'])) {
            $this->streamChatMedia(false);
            return;
        }
        if (isset($_GET['attachment'])) {
            $this->streamChatMedia(true);
            return;
        }

        $organizationId = (int) $_SESSION['user']['organization_id'];
        $currentUserId = (int) $_SESSION['user']['id'];
        $database = Database::connection();
        $contactsQuery = $database->prepare(
            'SELECT id, name, role FROM users
             WHERE organization_id = :organization_id AND id <> :current_user_id
             ORDER BY name'
        );
        $contactsQuery->execute([
            'organization_id' => $organizationId,
            'current_user_id' => $currentUserId,
        ]);
        $contacts = $contactsQuery->fetchAll();

        $unreadQuery = $database->prepare(
            'SELECT sender_id, COUNT(*) AS unread_count FROM messages
             WHERE organization_id = :organization_id AND receiver_id = :receiver_id AND is_read = 0
             GROUP BY sender_id'
        );
        $unreadQuery->execute([
            'organization_id' => $organizationId,
            'receiver_id' => $currentUserId,
        ]);
        $unreadCounts = [];
        foreach ($unreadQuery->fetchAll() as $row) {
            $unreadCounts[(int) $row['sender_id']] = (int) $row['unread_count'];
        }

        $peerId = null;
        $peer = null;
        $messages = [];
        $requestedPeer = $_GET['with'] ?? '';
        if ($requestedPeer !== '') {
            if (!\is_string($requestedPeer) && !\is_int($requestedPeer)) {
                http_response_code(404);
                render('errors/404', ['pageTitle' => 'Discussion introuvable']);
                return;
            }
            $validatedPeerId = filter_var($requestedPeer, FILTER_VALIDATE_INT);
            if ($validatedPeerId === false || $validatedPeerId < 1) {
                http_response_code(404);
                render('errors/404', ['pageTitle' => 'Discussion introuvable']);
                return;
            }
            $peerId = (int) $validatedPeerId;
            $peer = $this->chatPartner($peerId);
            if (!$peer) {
                http_response_code(404);
                render('errors/404', ['pageTitle' => 'Discussion introuvable']);
                return;
            }

            $markRead = $database->prepare(
                'UPDATE messages SET is_read = 1, read_at = CURRENT_TIMESTAMP
                 WHERE organization_id = :organization_id AND sender_id = :sender_id
                   AND receiver_id = :receiver_id AND is_read = 0'
            );
            $markRead->execute([
                'organization_id' => $organizationId,
                'sender_id' => $peerId,
                'receiver_id' => $currentUserId,
            ]);
            unset($unreadCounts[$peerId]);

            $messagesQuery = $database->prepare(
                'SELECT m.id, m.sender_id, m.receiver_id, m.message_type, m.message_content,
                        m.audio_mime, m.audio_duration, m.attachment_mime, m.attachment_name,
                        m.is_read, m.created_at, u.name AS sender_name
                 FROM messages m JOIN users u ON u.id = m.sender_id
                 WHERE m.organization_id = :organization_id
                   AND ((m.sender_id = :current_sender AND m.receiver_id = :peer_receiver)
                     OR (m.sender_id = :peer_sender AND m.receiver_id = :current_receiver))
                 ORDER BY m.created_at DESC, m.id DESC LIMIT 100'
            );
            $messagesQuery->execute([
                'organization_id' => $organizationId,
                'current_sender' => $currentUserId,
                'peer_receiver' => $peerId,
                'peer_sender' => $peerId,
                'current_receiver' => $currentUserId,
            ]);
            $messages = array_reverse($messagesQuery->fetchAll());
        }

        if (isset($_GET['poll']) && $peerId !== null) {
            $responseMessages = [];
            foreach ($messages as $message) {
                $responseMessages[] = [
                    'id' => (int) $message['id'],
                    'sender_id' => (int) $message['sender_id'],
                    'sender_name' => $message['sender_name'],
                    'message_type' => $message['message_type'],
                    'message_content' => $message['message_content'],
                    'audio_duration' => $message['audio_duration'] === null ? null : (float) $message['audio_duration'],
                    'audio_url' => $message['message_type'] === 'audio'
                        ? url('chat', ['audio' => (int) $message['id']])
                        : null,
                    'attachment_name' => $message['attachment_name'],
                    'attachment_url' => \in_array($message['message_type'], ['image', 'pdf'], true)
                        ? url('chat', ['attachment' => (int) $message['id']])
                        : null,
                    'is_read' => (bool) $message['is_read'],
                    'created_at' => $message['created_at'],
                ];
            }
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($responseMessages, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            exit;
        }

        render('chat/index', [
            'pageTitle' => $peer ? 'Discussion avec ' . $peer['name'] : 'Discussions',
            'contacts' => $contacts,
            'unreadCounts' => $unreadCounts,
            'selectedPeer' => $peer,
            'messages' => $messages,
            'currentUserId' => $currentUserId,
            'canSend' => can_edit(),
        ]);
    }

    // Enregistre un message texte, une note vocale ou une pièce jointe autorisée.
    private function sendChatMessage(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas d’envoyer un message.');
        }

        $peerValue = $_POST['with'] ?? '';
        if (!\is_string($peerValue) && !\is_int($peerValue)) {
            throw new \InvalidArgumentException('Le destinataire sélectionné est invalide.');
        }
        $peerId = filter_var($peerValue, FILTER_VALIDATE_INT);
        if ($peerId === false || $peerId < 1 || !$this->chatPartner((int) $peerId)) {
            throw new \InvalidArgumentException('Le destinataire sélectionné est invalide.');
        }

        $contentValue = $_POST['message_content'] ?? '';
        if (!\is_string($contentValue)) {
            throw new \InvalidArgumentException('Le texte du message est invalide.');
        }
        $content = trim($contentValue);
        if (mb_strlen($content) > 4000) {
            throw new \InvalidArgumentException('Le message texte ne peut pas dépasser 4 000 caractères.');
        }

        $upload = $_FILES['audio_file'] ?? null;
        $hasAudio = \is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $attachmentUpload = $_FILES['attachment_file'] ?? null;
        $hasAttachment = \is_array($attachmentUpload) &&
            ($attachmentUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (($content === '' && !$hasAudio && !$hasAttachment) ||
            ($hasAudio && ($content !== '' || $hasAttachment))) {
            throw new \InvalidArgumentException('Envoyez un texte, un vocal, une photo ou un PDF. Un vocal ne peut pas être combiné avec un autre contenu.');
        }

        $messageType = 'text';
        $audioPath = null;
        $audioMime = null;
        $audioDuration = null;
        $absoluteAudioPath = null;
        $attachmentPath = null;
        $attachmentMime = null;
        $attachmentName = null;
        $attachmentSize = null;
        $absoluteAttachmentPath = null;
        $organizationId = (int) $_SESSION['user']['organization_id'];
        if ($hasAudio) {
            $temporaryPath = $upload['tmp_name'] ?? null;
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
                !\is_string($temporaryPath) || !\is_uploaded_file($temporaryPath)) {
                throw new \InvalidArgumentException('L’enregistrement audio n’a pas pu être transféré.');
            }
            $uploadSize = filter_var($upload['size'] ?? null, FILTER_VALIDATE_INT);
            if ($uploadSize === false || $uploadSize < 1 || $uploadSize > 10 * 1024 * 1024) {
                throw new \InvalidArgumentException('La note vocale doit peser au maximum 10 Mo.');
            }
            $durationValue = $_POST['audio_duration'] ?? null;
            if (!\is_scalar($durationValue) || !is_numeric($durationValue) ||
                !is_finite((float) $durationValue) || (float) $durationValue < 0.1 || (float) $durationValue > 300) {
                throw new \InvalidArgumentException('La durée de la note vocale est invalide (maximum : 5 minutes).');
            }
            $audioDuration = round((float) $durationValue, 2);

            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
            $allowedAudioTypes = [
                'audio/webm' => ['mime' => 'audio/webm', 'extension' => 'webm'],
                'video/webm' => ['mime' => 'audio/webm', 'extension' => 'webm'],
                'audio/ogg' => ['mime' => 'audio/ogg', 'extension' => 'ogg'],
                'application/ogg' => ['mime' => 'audio/ogg', 'extension' => 'ogg'],
                'audio/mp4' => ['mime' => 'audio/mp4', 'extension' => 'm4a'],
                'audio/mpeg' => ['mime' => 'audio/mpeg', 'extension' => 'mp3'],
            ];
            if (!\is_string($mime) || !isset($allowedAudioTypes[$mime])) {
                throw new \InvalidArgumentException('Format audio non pris en charge. Formats acceptés : WebM, Ogg et MP4.');
            }
            $audioMime = $allowedAudioTypes[$mime]['mime'];
            $messageType = 'audio';
            $relativeDirectory = 'messages/' . $organizationId;
            $absoluteDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;
            if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0750, true) && !is_dir($absoluteDirectory)) {
                throw new \RuntimeException('Le dossier privé des messages vocaux n’a pas pu être créé.');
            }
            $storedName = bin2hex(random_bytes(20)) . '.' . $allowedAudioTypes[$mime]['extension'];
            $absoluteAudioPath = $absoluteDirectory . '/' . $storedName;
            if (!move_uploaded_file($temporaryPath, $absoluteAudioPath)) {
                throw new \RuntimeException('La note vocale n’a pas pu être enregistrée.');
            }
            $audioPath = $relativeDirectory . '/' . $storedName;
        } elseif ($hasAttachment) {
            $temporaryPath = $attachmentUpload['tmp_name'] ?? null;
            if (($attachmentUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
                !\is_string($temporaryPath) || !\is_uploaded_file($temporaryPath)) {
                throw new \InvalidArgumentException('La pièce jointe n’a pas pu être transférée.');
            }
            $uploadSize = filter_var($attachmentUpload['size'] ?? null, FILTER_VALIDATE_INT);
            if ($uploadSize === false || $uploadSize < 1 || $uploadSize > 10 * 1024 * 1024) {
                throw new \InvalidArgumentException('La photo ou le PDF doit peser au maximum 10 Mo.');
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
            $allowedAttachmentTypes = [
                'image/jpeg' => ['type' => 'image', 'extension' => 'jpg'],
                'image/png' => ['type' => 'image', 'extension' => 'png'],
                'image/webp' => ['type' => 'image', 'extension' => 'webp'],
                'application/pdf' => ['type' => 'pdf', 'extension' => 'pdf'],
            ];
            if (!\is_string($mime) || !isset($allowedAttachmentTypes[$mime])) {
                throw new \InvalidArgumentException('Formats acceptés : photos JPEG, PNG, WebP et documents PDF.');
            }
            $messageType = $allowedAttachmentTypes[$mime]['type'];
            $attachmentMime = $mime;
            $attachmentSize = $uploadSize;
            $clientFileName = $attachmentUpload['name'] ?? null;
            if (!\is_string($clientFileName)) {
                throw new \InvalidArgumentException('Le nom de la pièce jointe est invalide.');
            }
            $originalName = basename(str_replace('\\', '/', $clientFileName));
            if ($originalName === '') {
                throw new \InvalidArgumentException('Le nom de la pièce jointe est invalide.');
            }
            $attachmentName = mb_substr($originalName, 0, 255);
            $relativeDirectory = 'messages/' . $organizationId;
            $absoluteDirectory = dirname(__DIR__, 2) . '/storage/' . $relativeDirectory;
            if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0750, true) && !is_dir($absoluteDirectory)) {
                throw new \RuntimeException('Le dossier privé des pièces jointes n’a pas pu être créé.');
            }
            $storedName = bin2hex(random_bytes(20)) . '.' . $allowedAttachmentTypes[$mime]['extension'];
            $absoluteAttachmentPath = $absoluteDirectory . '/' . $storedName;
            if (!move_uploaded_file($temporaryPath, $absoluteAttachmentPath)) {
                throw new \RuntimeException('La pièce jointe n’a pas pu être enregistrée.');
            }
            $attachmentPath = $relativeDirectory . '/' . $storedName;
        }

        try {
            $insert = Database::connection()->prepare(
                'INSERT INTO messages
                    (organization_id, sender_id, receiver_id, message_type, message_content,
                     audio_path, audio_mime, audio_duration, attachment_path, attachment_mime, attachment_name, attachment_size)
                 VALUES
                    (:organization_id, :sender_id, :receiver_id, :message_type, :message_content,
                     :audio_path, :audio_mime, :audio_duration, :attachment_path, :attachment_mime, :attachment_name, :attachment_size)'
            );
            $insert->execute([
                'organization_id' => $organizationId,
                'sender_id' => (int) $_SESSION['user']['id'],
                'receiver_id' => (int) $peerId,
                'message_type' => $messageType,
                'message_content' => $content !== '' ? $content : null,
                'audio_path' => $audioPath,
                'audio_mime' => $audioMime,
                'audio_duration' => $audioDuration,
                'attachment_path' => $attachmentPath,
                'attachment_mime' => $attachmentMime,
                'attachment_name' => $attachmentName,
                'attachment_size' => $attachmentSize,
            ]);
        } catch (\Throwable $exception) {
            if ($absoluteAudioPath !== null && is_file($absoluteAudioPath)) {
                unlink($absoluteAudioPath);
            }
            if ($absoluteAttachmentPath !== null && is_file($absoluteAttachmentPath)) {
                unlink($absoluteAttachmentPath);
            }
            throw $exception;
        }

        redirect('chat', ['with' => (int) $peerId]);
    }

    // Autorise l'accès aux médias uniquement à l'expéditeur et au destinataire.
    private function streamChatMedia(bool $attachment): never
    {
        $mediaId = filter_var($_GET[$attachment ? 'attachment' : 'audio'] ?? null, FILTER_VALIDATE_INT);
        if ($mediaId === false || $mediaId < 1) {
            http_response_code(404);
            exit('Média introuvable.');
        }
        $query = Database::connection()->prepare(
            'SELECT message_type, audio_path, audio_mime, attachment_path, attachment_mime FROM messages
             WHERE id = :id AND organization_id = :organization_id
               AND (sender_id = :sender_id OR receiver_id = :receiver_id) LIMIT 1'
        );
        $query->execute([
            'id' => $mediaId,
            'organization_id' => (int) $_SESSION['user']['organization_id'],
            'sender_id' => (int) $_SESSION['user']['id'],
            'receiver_id' => (int) $_SESSION['user']['id'],
        ]);
        $message = $query->fetch();
        if (!$message) {
            http_response_code(404);
            exit('Média introuvable.');
        }
        $allowedMimes = $attachment
            ? ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']
            : ['audio/webm', 'audio/ogg', 'audio/mp4', 'audio/mpeg'];
        $expectedTypes = $attachment ? ['image', 'pdf'] : ['audio'];
        $relativePath = $message[$attachment ? 'attachment_path' : 'audio_path'];
        $mime = $message[$attachment ? 'attachment_mime' : 'audio_mime'];
        $mimeExtensions = [
            'audio/webm' => 'webm',
            'audio/ogg' => 'ogg',
            'audio/mp4' => 'm4a',
            'audio/mpeg' => 'mp3',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        $expectedPrefix = 'messages/' . (int) $_SESSION['user']['organization_id'] . '/';
        if (!\in_array($message['message_type'], $expectedTypes, true) ||
            !\in_array($mime, $allowedMimes, true) ||
            !\is_string($relativePath) || !str_starts_with($relativePath, $expectedPrefix) ||
            !preg_match('/\Amessages\/[0-9]+\/[a-f0-9]{40}\.(webm|ogg|m4a|mp3|jpg|png|webp|pdf)\z/', $relativePath) ||
            pathinfo($relativePath, PATHINFO_EXTENSION) !== ($mimeExtensions[$mime] ?? '')) {
            http_response_code(404);
            exit('Média introuvable.');
        }

        $storageRoot = realpath(dirname(__DIR__, 2) . '/storage/messages');
        $mediaFile = realpath(dirname(__DIR__, 2) . '/storage/' . $relativePath);
        if (!$storageRoot || !$mediaFile || !str_starts_with($mediaFile, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($mediaFile)) {
            http_response_code(404);
            exit('Média introuvable.');
        }
        $fileNames = [
            'audio/webm' => 'message-vocal.webm',
            'audio/ogg' => 'message-vocal.ogg',
            'audio/mp4' => 'message-vocal.m4a',
            'audio/mpeg' => 'message-vocal.mp3',
            'image/jpeg' => 'photo.jpg',
            'image/png' => 'photo.png',
            'image/webp' => 'photo.webp',
            'application/pdf' => 'document.pdf',
        ];
        $fileName = $fileNames[$mime];
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($mediaFile));
        header('Content-Disposition: inline; filename="' . $fileName . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($mediaFile);
        exit;
    }

    // Retourne uniquement un autre compte de l'organisation courante.
    private function chatPartner(int $userId): ?array
    {
        $query = Database::connection()->prepare(
            'SELECT id, name, role FROM users
             WHERE id = :id AND organization_id = :organization_id AND id <> :current_user_id LIMIT 1'
        );
        $query->execute([
            'id' => $userId,
            'organization_id' => (int) $_SESSION['user']['organization_id'],
            'current_user_id' => (int) $_SESSION['user']['id'],
        ]);
        $partner = $query->fetch();
        return \is_array($partner) ? $partner : null;
    }

    private function account(): void
    {
        render('account/index', [
            'pageTitle' => 'Mon compte',
            'email' => $_SESSION['user']['email'],
        ]);
    }

    // Met à jour l'adresse de connexion et/ou le mot de passe du compte courant.
    private function updateAccount(): void
    {
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        if (!$email || $currentPassword === '') {
            flash('danger', 'Saisissez une adresse courriel valide et votre mot de passe actuel.');
            redirect('account');
        }
        if ($newPassword !== '' && (\strlen($newPassword) < 10 || $newPassword !== $passwordConfirmation)) {
            flash('danger', 'Le nouveau mot de passe doit comporter au moins 10 caractères et les deux saisies doivent correspondre.');
            redirect('account');
        }
        if ($newPassword === '' && $passwordConfirmation !== '') {
            flash('danger', 'Confirmez uniquement un nouveau mot de passe saisi.');
            redirect('account');
        }

        $database = Database::connection();
        $userId = (int) $_SESSION['user']['id'];
        $query = $database->prepare('SELECT email, password FROM users WHERE id = :id LIMIT 1');
        $query->execute(['id' => $userId]);
        $user = $query->fetch();
        if (!\is_array($user) || !password_verify($currentPassword, $user['password'])) {
            flash('danger', 'Le mot de passe actuel est incorrect.');
            redirect('account');
        }
        if ($email === $user['email'] && $newPassword === '') {
            flash('warning', 'Aucun changement à enregistrer.');
            redirect('account');
        }

        try {
            if ($newPassword !== '') {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $database->prepare(
                    'UPDATE users SET email = :email, password = :password WHERE id = :id'
                );
                $update->execute([
                    'email' => $email,
                    'password' => $passwordHash,
                    'id' => $userId,
                ]);
            } else {
                $update = $database->prepare('UPDATE users SET email = :email WHERE id = :id');
                $update->execute(['email' => $email, 'id' => $userId]);
            }
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('danger', 'Cette adresse courriel est déjà utilisée.');
                redirect('account');
            }
            throw $exception;
        }

        $_SESSION['user']['email'] = $email;
        session_regenerate_id(true);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        Activity::record($userId, null, 'account.credentials_updated', 'Identifiants du compte mis à jour.');
        flash('success', 'Vos identifiants ont été mis à jour.');
        redirect('account');
    }

    private function specialties(): void
    {
        render('specialties/index', [
            'pageTitle' => 'Spécialités',
            'specialties' => Specialty::labels(),
            'selectedSpecialties' => $_SESSION['user']['specialty_keys'] ?? [],
            'canManage' => is_manager(),
        ]);
    }

    private function saveSpecialties(): void
    {
        if (!is_manager()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de modifier les spécialités de l’espace.');
        }

        $selected = Specialty::validateSelection($_POST['specialties'] ?? null);
        $organizationId = (int) $_SESSION['user']['organization_id'];
        $selectedLookup = array_fill_keys($selected, true);
        $used = Database::connection()->prepare(
            'SELECT DISTINCT ps.specialty_key
             FROM project_specialties ps
             JOIN projects p ON p.id = ps.project_id
             WHERE p.organization_id = :organization_id'
        );
        $used->execute(['organization_id' => $organizationId]);
        foreach ($used->fetchAll(\PDO::FETCH_COLUMN) as $specialty) {
            if (!isset($selectedLookup[$specialty])) {
                flash('danger', 'Une spécialité utilisée par un chantier ne peut pas être retirée.');
                redirect('specialties');
            }
        }

        $database = Database::connection();
        $database->beginTransaction();
        try {
            $delete = $database->prepare(
                'DELETE FROM organization_specialties WHERE organization_id = :organization_id'
            );
            $delete->execute(['organization_id' => $organizationId]);
            $insert = $database->prepare(
                'INSERT INTO organization_specialties (organization_id, specialty_key)
                 VALUES (:organization_id, :specialty_key)'
            );
            foreach ($selected as $specialty) {
                $insert->execute([
                    'organization_id' => $organizationId,
                    'specialty_key' => $specialty,
                ]);
            }
            $database->commit();
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }

        $_SESSION['user']['specialty_keys'] = $selected;
        flash('success', 'Les spécialités de l’espace ont été mises à jour.');
        redirect('specialties');
    }

    // Ajoute un collaborateur uniquement pour un propriétaire ou administrateur.
    private function addMember(): void
    {
        if (!is_manager()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de gérer les collaborateurs.');
        }
        $name = required_string('name', 120);
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $role = (string) ($_POST['role'] ?? 'member');
        if (!$email || !in_array($role, ['admin', 'member', 'viewer'], true)) {
            flash('danger', 'Vérifiez le courriel et le rôle du collaborateur.');
            redirect('team');
        }
        $password = bin2hex(random_bytes(12));
        $roleLabels = [
            'admin' => 'Administrateur',
            'member' => 'Membre',
            'viewer' => 'Observateur',
        ];
        $database = Database::connection();
        $database->beginTransaction();
        try {
            $insert = $database->prepare(
                'INSERT INTO users (organization_id, name, email, password, role)
                 VALUES (:organization_id, :name, :email, :password, :role)'
            );
            $insert->execute([
                'organization_id' => (int) $_SESSION['user']['organization_id'],
                'name' => $name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
            ]);
            CollaboratorMailer::sendCollaboratorCredentials(
                $email,
                $name,
                $roleLabels[$role],
                $password,
                (string) $_SESSION['user']['name'],
                (string) $_SESSION['user']['email']
            );
            $database->commit();
        } catch (\Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            if ($exception instanceof \PDOException && $exception->getCode() === '23000') {
                flash('danger', 'Cette adresse courriel est déjà utilisée.');
                redirect('team');
            }
            throw $exception;
        }
        Activity::record((int) $_SESSION['user']['id'], null, 'team.member_added', 'Collaborateur ajouté : ' . $name);
        flash('success', 'Le compte a été créé et les identifiants ont été envoyés à ' . $email . '.');
        redirect('team');
    }

    // Affiche un outil pédagogique clairement distinct d'un calcul structurel.
    private function beam(): void
    {
        render('beam/index', [
            'pageTitle' => 'Aide illustrative — poutre',
            'result' => $_SESSION['beam_result'] ?? null,
        ]);
        unset($_SESSION['beam_result']);
    }

    // Calcule uniquement le moment pédagogique d'une poutre simplement appuyée.
    private function calculateBeam(): void
    {
        $span = filter_var($_POST['span'] ?? null, FILTER_VALIDATE_FLOAT);
        $load = filter_var($_POST['load'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($span === false || $load === false || $span <= 0 || $span > 100 || $load < 0 || $load > 10000) {
            flash('danger', 'Saisissez une portée de 0 à 100 m et une charge répartie de 0 à 10 000 kN/m.');
            redirect('beam');
        }
        $_SESSION['beam_result'] = [
            'span' => $span,
            'load' => $load,
            'moment' => $load * $span * $span / 8,
        ];
        redirect('beam');
    }

    // Affiche les documents appartenant à l'organisation courante.
    private function documents(): void
    {
        if (isset($_GET['download'])) {
            $this->downloadDocument((int) $_GET['download']);
            return;
        }
        $organizationId = (int) $_SESSION['user']['organization_id'];
        $query = Database::connection()->prepare(
            'SELECT d.*, p.name AS project_name, u.name AS uploader_name
             FROM documents d LEFT JOIN projects p ON p.id = d.project_id
             JOIN users u ON u.id = d.user_id
             WHERE d.organization_id = :organization_id ORDER BY d.created_at DESC'
        );
        $query->execute(['organization_id' => $organizationId]);
        $projects = Database::connection()->prepare(
            'SELECT id, name FROM projects WHERE organization_id = :organization_id ORDER BY name'
        );
        $projects->execute(['organization_id' => $organizationId]);
        render('documents/index', [
            'pageTitle' => 'Documents',
            'documents' => $query->fetchAll(),
            'projects' => $projects->fetchAll(),
        ]);
    }

    // Sauvegarde un fichier avec nom aléatoire et type MIME vérifié côté serveur.
    private function uploadDocument(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de déposer un document.');
        }
        $upload = $_FILES['file'] ?? null;
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('danger', 'Sélectionnez un fichier valide.');
            redirect('documents');
        }
        if ((int) $upload['size'] > 10 * 1024 * 1024) {
            flash('danger', 'La taille maximale autorisée est de 10 Mo.');
            redirect('documents');
        }
        $allowedTypes = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        ];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!isset($allowedTypes[$mime])) {
            flash('danger', 'Formats autorisés : PDF, JPEG, PNG, DOCX et XLSX.');
            redirect('documents');
        }

        $projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        if ($projectId && !Organization::project($projectId)) {
            flash('danger', 'Le chantier sélectionné est invalide.');
            redirect('documents');
        }
        $organizationId = (int) $_SESSION['user']['organization_id'];
        $relativeDirectory = 'storage/uploads/' . $organizationId;
        $absoluteDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;
        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0750, true) && !is_dir($absoluteDirectory)) {
            throw new \RuntimeException('Le dossier privé des documents n’a pas pu être créé.');
        }
        $storedName = bin2hex(random_bytes(20)) . '.' . $allowedTypes[$mime];
        if (!move_uploaded_file($upload['tmp_name'], $absoluteDirectory . '/' . $storedName)) {
            throw new \RuntimeException('Le fichier n’a pas pu être enregistré.');
        }

        $insert = Database::connection()->prepare(
            'INSERT INTO documents (organization_id, project_id, user_id, original_name, stored_name, mime_type, size)
             VALUES (:organization_id, :project_id, :user_id, :original_name, :stored_name, :mime_type, :size)'
        );
        $originalName = basename((string) $upload['name']);
        $insert->execute([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'user_id' => (int) $_SESSION['user']['id'],
            'original_name' => mb_substr($originalName, 0, 255),
            'stored_name' => $relativeDirectory . '/' . $storedName,
            'mime_type' => $mime,
            'size' => (int) $upload['size'],
        ]);
        Activity::record((int) $_SESSION['user']['id'], $projectId, 'document.uploaded', 'Document déposé : ' . $originalName);
        flash('success', 'Le document a été ajouté.');
        redirect('documents');
    }

    // Télécharge un document uniquement après vérification de l'organisation.
    private function downloadDocument(int $documentId): never
    {
        $query = Database::connection()->prepare(
            'SELECT original_name, stored_name, mime_type FROM documents
             WHERE id = :id AND organization_id = :organization_id LIMIT 1'
        );
        $query->execute([
            'id' => $documentId,
            'organization_id' => (int) $_SESSION['user']['organization_id'],
        ]);
        $document = $query->fetch();
        if (!$document) {
            http_response_code(404);
            exit('Document introuvable.');
        }
        $storageRoot = realpath(dirname(__DIR__, 2) . '/storage/uploads');
        $filePath = realpath(dirname(__DIR__, 2) . '/' . $document['stored_name']);
        if (!$storageRoot || !$filePath || !str_starts_with($filePath, $storageRoot . DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException('Le fichier demandé est absent du stockage privé.');
        }
        header('Content-Type: ' . $document['mime_type']);
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: attachment; filename="' . rawurlencode($document['original_name']) . '"');
        readfile($filePath);
        exit;
    }

    // Confirme strictement une date au format AAAA-MM-JJ.
    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
