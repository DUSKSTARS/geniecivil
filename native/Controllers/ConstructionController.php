<?php
namespace Native\Controllers;

use Native\Core\Activity;
use Native\Core\ConstructionCalculator;
use Native\Core\Database;
use Native\Core\Organization;

final class ConstructionController
{
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $this->saveCalculation();
            return;
        }

        $organizationId = (int) $_SESSION['user']['organization_id'];
        $database = Database::connection();
        $projectId = filter_var($_GET['project_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        if ($projectId && !Organization::project($projectId)) {
            http_response_code(404);
            render('errors/404', ['pageTitle' => 'Chantier introuvable']);
            return;
        }

        $projectsQuery = $database->prepare(
            'SELECT id, name FROM projects WHERE organization_id = :organization_id ORDER BY name'
        );
        $projectsQuery->execute(['organization_id' => $organizationId]);

        $viewCalculation = null;
        if (isset($_GET['view'])) {
            $calculationQuery = $database->prepare(
                'SELECT c.*, p.name AS project_name, u.name AS author_name
                 FROM construction_calculations c
                 LEFT JOIN projects p ON p.id = c.project_id
                 JOIN users u ON u.id = c.user_id
                 WHERE c.id = :id AND c.organization_id = :organization_id LIMIT 1'
            );
            $calculationQuery->execute([
                'id' => (int) $_GET['view'],
                'organization_id' => $organizationId,
            ]);
            $row = $calculationQuery->fetch();
            if (!$row) {
                http_response_code(404);
                render('errors/404', ['pageTitle' => 'Calcul introuvable']);
                return;
            }
            $row['result'] = json_decode($row['result_json'], true, 512, JSON_THROW_ON_ERROR);
            $row['inputs'] = json_decode($row['inputs_json'], true, 512, JSON_THROW_ON_ERROR);
            $viewCalculation = $row;
        }

        $historySql = 'SELECT c.id, c.title, c.work_type, c.created_at, p.name AS project_name, u.name AS author_name
                       FROM construction_calculations c
                       LEFT JOIN projects p ON p.id = c.project_id
                       JOIN users u ON u.id = c.user_id
                       WHERE c.organization_id = :organization_id';
        $historyParameters = ['organization_id' => $organizationId];
        if ($projectId !== null) {
            $historySql .= ' AND c.project_id = :project_id';
            $historyParameters['project_id'] = $projectId;
        }
        $historySql .= ' ORDER BY c.created_at DESC, c.id DESC LIMIT 50';
        $historyQuery = $database->prepare($historySql);
        $historyQuery->execute($historyParameters);

        render('calculations/index', [
            'pageTitle' => 'Calculs de construction',
            'types' => ConstructionCalculator::types(),
            'projects' => $projectsQuery->fetchAll(),
            'history' => $historyQuery->fetchAll(),
            'selectedProjectId' => $projectId,
            'viewCalculation' => $viewCalculation,
            'canSave' => can_edit(),
        ]);
    }

    private function saveCalculation(): void
    {
        if (!can_edit()) {
            http_response_code(403);
            exit('Votre rôle ne permet pas d’enregistrer un calcul.');
        }

        $title = required_string('title', 180);
        $result = ConstructionCalculator::calculate($_POST);
        $projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $project = $projectId ? Organization::project($projectId) : null;
        if ($projectId && !$project) {
            throw new \InvalidArgumentException('Le chantier sélectionné est invalide.');
        }

        $database = Database::connection();
        $insert = $database->prepare(
            'INSERT INTO construction_calculations
                (organization_id, project_id, user_id, title, work_type, inputs_json, result_json)
             VALUES
                (:organization_id, :project_id, :user_id, :title, :work_type, :inputs_json, :result_json)'
        );
        $insert->execute([
            'organization_id' => (int) $_SESSION['user']['organization_id'],
            'project_id' => $projectId,
            'user_id' => (int) $_SESSION['user']['id'],
            'title' => $title,
            'work_type' => $result['type_label'],
            'inputs_json' => json_encode($result['inputs'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'result_json' => json_encode($result['metrics'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);

        $calculationId = (int) $database->lastInsertId();
        Activity::record(
            (int) $_SESSION['user']['id'],
            $projectId,
            'construction.calculation_saved',
            'Calcul enregistré : ' . $title
        );
        flash('success', 'Le calcul a été enregistré et partagé avec les collaborateurs de votre espace.');
        redirect('calculations', ['view' => $calculationId]);
    }
}
