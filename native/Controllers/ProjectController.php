<?php
// Place la gestion des chantiers et du carnet dans l'espace natif.
namespace Native\Controllers;

// Importe les services PDO, d'audit et de vérification du périmètre.
use Native\Core\Activity;
use Native\Core\Database;
use Native\Core\Organization;
use Native\Core\Specialty;

// Gère les chantiers et leurs observations de terrain.
final class ProjectController
{
    // Traite les formulaires puis affiche la liste ou la fiche d'un chantier.
    public function handle(string $page): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            if ($page === 'projects') {
                $this->createProject();
                return;
            }
            $this->createEntry();
            return;
        }

        if ($page === 'projects') {
            $this->listProjects();
            return;
        }
        $this->showProject();
    }

    // Affiche la liste des chantiers de l'organisation active.
    private function listProjects(): void
    {
        $statement = Database::connection()->prepare(
            'SELECT p.*, COUNT(t.id) AS task_count FROM projects p
             LEFT JOIN tasks t ON t.project_id = p.id
             WHERE p.organization_id = :organization_id
             GROUP BY p.id ORDER BY p.updated_at DESC'
        );
        $statement->execute(['organization_id' => (int) $_SESSION['user']['organization_id']]);
        $specialtyQuery = Database::connection()->prepare(
            'SELECT ps.project_id, ps.specialty_key
             FROM project_specialties ps
             JOIN projects p ON p.id = ps.project_id
             WHERE p.organization_id = :organization_id'
        );
        $specialtyQuery->execute(['organization_id' => (int) $_SESSION['user']['organization_id']]);
        $projectSpecialties = [];
        foreach ($specialtyQuery->fetchAll() as $row) {
            $projectSpecialties[$row['project_id']][] = $row['specialty_key'];
        }
        render('projects/index', [
            'pageTitle' => 'Mes chantiers',
            'projects' => $statement->fetchAll(),
            'projectSpecialties' => $projectSpecialties,
            'specialtyLabels' => Specialty::labels(),
            'availableSpecialties' => Specialty::labelsFor(
                $_SESSION['user']['specialty_keys'] ?? []
            ),
        ]);
    }

    // Valide puis enregistre un nouveau chantier et son historique.
    private function createProject(): void
    {
        if (!is_manager()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de créer un chantier.');
        }

        $name = required_string('name', 180);
        $location = required_string('location', 180);
        $status = (string) ($_POST['status'] ?? 'preparation');
        $selectedSpecialties = Specialty::validateSelection($_POST['specialties'] ?? null);
        $availableSpecialties = Specialty::keysForOrganization((int) $_SESSION['user']['organization_id']);
        if (array_diff($selectedSpecialties, $availableSpecialties)) {
            throw new \InvalidArgumentException('Sélectionnez uniquement les spécialités activées pour votre espace.');
        }
        if (!in_array($status, ['preparation', 'active', 'paused', 'completed'], true)) {
            flash('danger', 'Le statut choisi est invalide.');
            redirect('projects');
        }

        $database = Database::connection();
        $database->beginTransaction();
        try {
            $insert = $database->prepare(
                'INSERT INTO projects (organization_id, owner_id, name, reference, location, client_name, description, status, starts_at, ends_at, budget)
                 VALUES (:organization_id, :owner_id, :name, :reference, :location, :client_name, :description, :status, :starts_at, :ends_at, :budget)'
            );
            $insert->execute([
                'organization_id' => (int) $_SESSION['user']['organization_id'],
                'owner_id' => (int) $_SESSION['user']['id'],
                'name' => $name,
                'reference' => optional_string('reference', 80),
                'location' => $location,
                'client_name' => optional_string('client_name', 180),
                'description' => optional_string('description', 5000),
                'status' => $status,
                'starts_at' => $this->optionalDate('starts_at'),
                'ends_at' => $this->optionalDate('ends_at'),
                'budget' => $this->optionalBudget(),
            ]);
            $projectId = (int) $database->lastInsertId();

            $member = $database->prepare(
                'INSERT INTO project_user (project_id, user_id, project_role) VALUES (:project_id, :user_id, :project_role)'
            );
            $member->execute([
                'project_id' => $projectId,
                'user_id' => (int) $_SESSION['user']['id'],
                'project_role' => (string) $_SESSION['user']['role'],
            ]);

            $specialtyInsert = $database->prepare(
                'INSERT INTO project_specialties (project_id, specialty_key) VALUES (:project_id, :specialty_key)'
            );
            foreach ($selectedSpecialties as $specialty) {
                $specialtyInsert->execute(['project_id' => $projectId, 'specialty_key' => $specialty]);
            }
            $database->commit();
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }
        Activity::record((int) $_SESSION['user']['id'], $projectId, 'project.created', 'Chantier créé : ' . $name);
        flash('success', 'Le chantier a été créé.');
        redirect('project', ['id' => $projectId]);
    }

    // Affiche la fiche chantier après vérification de son organisation.
    private function showProject(): void
    {
        $projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $project = Organization::project((int) $projectId);
        if (!$project) {
            http_response_code(404);
            render('errors/404', ['pageTitle' => 'Chantier introuvable']);
            return;
        }

        $database = Database::connection();
        $entries = $database->prepare(
            'SELECT e.*, u.name AS author_name FROM site_entries e
             JOIN users u ON u.id = e.user_id WHERE e.project_id = :project_id
             ORDER BY e.entry_date DESC, e.id DESC LIMIT 50'
        );
        $entries->execute(['project_id' => $project['id']]);
        $tasks = $database->prepare(
            'SELECT t.*, u.name AS assignee_name FROM tasks t
             LEFT JOIN users u ON u.id = t.assignee_id WHERE t.project_id = :project_id
             ORDER BY t.due_at IS NULL, t.due_at LIMIT 30'
        );
        $tasks->execute(['project_id' => $project['id']]);
        $members = $database->prepare(
            'SELECT u.name, pu.project_role FROM project_user pu JOIN users u ON u.id = pu.user_id
             WHERE pu.project_id = :project_id ORDER BY u.name'
        );
        $members->execute(['project_id' => $project['id']]);
        $specialtyQuery = $database->prepare(
            'SELECT specialty_key FROM project_specialties WHERE project_id = :project_id ORDER BY specialty_key'
        );
        $specialtyQuery->execute(['project_id' => $project['id']]);

        render('projects/show', [
            'pageTitle' => $project['name'],
            'project' => $project,
            'entries' => $entries->fetchAll(),
            'tasks' => $tasks->fetchAll(),
            'members' => $members->fetchAll(),
            'specialties' => Specialty::labelsFor($specialtyQuery->fetchAll(\PDO::FETCH_COLUMN)),
        ]);
    }

    // Enregistre une observation validée et une photo privée facultative.
    private function createEntry(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas de modifier le carnet de chantier.');
        }

        $projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $project = Organization::project((int) $projectId);
        if (!$project) {
            http_response_code(404);
            exit('Chantier introuvable.');
        }

        $entryDate = (string) ($_POST['entry_date'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $entryDate);
        if (!$date || $date->format('Y-m-d') !== $entryDate) {
            flash('danger', 'La date de l’observation est invalide.');
            redirect('project', ['id' => $projectId]);
        }

        $photoPath = $this->storePhoto((int) $_SESSION['user']['organization_id']);
        $insert = Database::connection()->prepare(
            'INSERT INTO site_entries (project_id, user_id, entry_date, weather, title, content, photo_path)
             VALUES (:project_id, :user_id, :entry_date, :weather, :title, :content, :photo_path)'
        );
        $title = required_string('title', 180);
        $insert->execute([
            'project_id' => (int) $projectId,
            'user_id' => (int) $_SESSION['user']['id'],
            'entry_date' => $entryDate,
            'weather' => optional_string('weather', 100),
            'title' => $title,
            'content' => required_string('content', 5000),
            'photo_path' => $photoPath,
        ]);
        Activity::record((int) $_SESSION['user']['id'], (int) $projectId, 'entry.created', 'Observation ajoutée : ' . $title);
        flash('success', 'L’observation a été ajoutée au carnet.');
        redirect('project', ['id' => $projectId]);
    }

    // Sauvegarde uniquement les photos JPEG, PNG ou WebP sous un nom aléatoire.
    private function storePhoto(int $organizationId): ?string
    {
        if (empty($_FILES['photo']['name'])) {
            return null;
        }
        $upload = $_FILES['photo'];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $upload['size'] > 5 * 1024 * 1024) {
            throw new \RuntimeException('La photo dépasse la taille maximale de 5 Mo ou le transfert a échoué.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            throw new \RuntimeException('Seules les photos JPEG, PNG ou WebP sont acceptées.');
        }

        $relativeDirectory = 'storage/uploads/' . $organizationId;
        $absoluteDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;
        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0750, true) && !is_dir($absoluteDirectory)) {
            throw new \RuntimeException('Le dossier privé des photos n’a pas pu être créé.');
        }
        $storedName = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($upload['tmp_name'], $absoluteDirectory . '/' . $storedName)) {
            throw new \RuntimeException('La photo n’a pas pu être enregistrée.');
        }
        return $relativeDirectory . '/' . $storedName;
    }

    // Retourne une date vide ou refuse une date qui ne respecte pas le format ISO.
    private function optionalDate(string $key): ?string
    {
        $value = trim((string) ($_POST[$key] ?? ''));
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('Une date du chantier est invalide.');
        }
        return $value;
    }

    // Valide un budget monétaire facultatif et non négatif.
    private function optionalBudget(): ?string
    {
        $value = trim((string) ($_POST['budget'] ?? ''));
        if ($value === '') {
            return null;
        }
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 999999999) {
            throw new \InvalidArgumentException('Le budget doit être un nombre positif valide.');
        }
        return number_format((float) $value, 2, '.', '');
    }
}
