<?php
namespace Native\Core;

final class Specialty
{
    private const LABELS = [
        'building' => 'Génie civil bâtiment',
        'roads' => 'Travaux publics et routes',
        'hydraulics' => 'Hydraulique et assainissement',
        'topography' => 'Topographie',
        'geotechnics' => 'Géotechnique',
        'project_management' => 'Gestion de projets BTP',
    ];

    public static function labels(): array
    {
        return self::LABELS;
    }

    public static function labelsFor(array $keys): array
    {
        return array_intersect_key(self::LABELS, array_fill_keys($keys, true));
    }

    public static function keysForOrganization(int $organizationId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT specialty_key FROM organization_specialties
             WHERE organization_id = :organization_id ORDER BY specialty_key'
        );
        $statement->execute(['organization_id' => $organizationId]);
        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function validateSelection(mixed $submitted): array
    {
        if (!is_array($submitted)) {
            throw new \InvalidArgumentException('Sélectionnez au moins une spécialité.');
        }

        $selected = [];
        foreach ($submitted as $key) {
            if (!is_string($key) || !array_key_exists($key, self::LABELS)) {
                throw new \InvalidArgumentException('Une spécialité sélectionnée est invalide.');
            }
            $selected[$key] = $key;
        }
        if ($selected === []) {
            throw new \InvalidArgumentException('Sélectionnez au moins une spécialité.');
        }

        return array_values($selected);
    }
}
