<?php
namespace Native\Core;

final class ConstructionCalculator
{
    private const TYPES = [
        'masonry' => 'Mur en briques ou parpaings',
        'foundation' => 'Fondation / semelle',
        'column' => 'Poteaux',
        'slab' => 'Dalle',
        'beam' => 'Poutres',
        'concrete' => 'Autre ouvrage en béton',
    ];

    public static function types(): array
    {
        return self::TYPES;
    }

    public static function calculate(array $input): array
    {
        $type = (string) ($input['work_type'] ?? '');
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Sélectionnez un type d’ouvrage valide.');
        }

        $normalized = ['work_type' => $type];
        $waste = self::number($input, 'waste_pct', 'La marge de pertes', 0, 30);
        $dosage = self::number($input, 'dosage', 'Le dosage de ciment', 150, 500);
        $normalized['waste_pct'] = $waste;
        $normalized['dosage'] = $dosage;

        if ($type === 'masonry') {
            return self::calculateMasonry($input, $normalized, $waste, $dosage);
        }

        return self::calculateConcrete($input, $normalized, $waste, $dosage, $type);
    }

    private static function calculateMasonry(array $input, array $normalized, float $waste, float $dosage): array
    {
        $length = self::number($input, 'length', 'La longueur du mur', 0.01, 1000);
        $height = self::number($input, 'height', 'La hauteur du mur', 0.01, 1000);
        $openings = self::number($input, 'openings', 'La surface des ouvertures', 0, 1000000);
        $unitLength = self::number($input, 'unit_length_cm', 'La longueur de la brique ou du bloc', 1, 100);
        $unitHeight = self::number($input, 'unit_height_cm', 'La hauteur de la brique ou du bloc', 1, 100);
        $unitDepth = self::number($input, 'unit_depth_cm', 'L’épaisseur de la brique ou du bloc', 1, 200);
        $joint = self::number($input, 'joint_cm', 'L’épaisseur du joint', 0, 5);
        $grossArea = $length * $height;
        if ($openings >= $grossArea) {
            throw new \InvalidArgumentException('La surface des ouvertures doit être inférieure à celle du mur.');
        }

        $netArea = $grossArea - $openings;
        $theoreticalUnits = $netArea / (($unitLength + $joint) / 100 * (($unitHeight + $joint) / 100));
        $roundedTheoreticalUnits = (int) ceil($theoreticalUnits);
        $unitsWithWaste = (int) ceil($roundedTheoreticalUnits * (1 + $waste / 100));
        $wallVolume = $netArea * ($unitDepth / 100);
        $unitVolume = $unitLength / 100 * ($unitHeight / 100) * ($unitDepth / 100);
        $mortarVolume = max(0, $wallVolume - $theoreticalUnits * $unitVolume);
        $cementBags = (int) ceil($mortarVolume * $dosage / 50);

        $normalized += [
            'length' => $length,
            'height' => $height,
            'openings' => $openings,
            'unit_length_cm' => $unitLength,
            'unit_height_cm' => $unitHeight,
            'unit_depth_cm' => $unitDepth,
            'joint_cm' => $joint,
        ];

        return [
            'type_label' => self::TYPES['masonry'],
            'inputs' => $normalized,
            'metrics' => [
                'net_area' => self::metric('Surface nette', $netArea, 'm²', 2),
                'theoretical_units' => self::metric('Quantité théorique', $roundedTheoreticalUnits, 'unités', 0),
                'units_with_waste' => self::metric('Briques / blocs avec pertes', $unitsWithWaste, 'unités', 0),
                'mortar' => self::metric('Mortier estimé', $mortarVolume, 'm³', 3),
                'cement_bags' => self::metric('Ciment pour mortier (sacs de 50 kg)', $cementBags, 'sacs', 0),
                'sand' => self::metric('Sable pour mortier', $mortarVolume, 'm³', 3),
                'waste' => self::metric('Marge de pertes', $waste, '%', 0),
            ],
        ];
    }

    private static function calculateConcrete(
        array $input,
        array $normalized,
        float $waste,
        float $dosage,
        string $type
    ): array {
        $length = self::number($input, 'length', 'La longueur', 0.01, 1000);
        $width = self::number($input, 'width', 'La largeur', 0.01, 1000);
        $height = self::number($input, 'height', 'L’épaisseur ou la hauteur', 0.01, 1000);
        $quantity = self::integer($input, 'quantity', 'Le nombre d’éléments', 1, 100000);
        $baseVolume = $length * $width * $height * $quantity;
        $volumeWithWaste = $baseVolume * (1 + $waste / 100);
        $cementBags = (int) ceil($volumeWithWaste * $dosage / 50);

        $normalized += [
            'length' => $length,
            'width' => $width,
            'height' => $height,
            'quantity' => $quantity,
        ];

        return [
            'type_label' => self::TYPES[$type],
            'inputs' => $normalized,
            'metrics' => [
                'volume' => self::metric('Volume géométrique', $baseVolume, 'm³', 3),
                'volume_with_waste' => self::metric('Béton à prévoir (avec pertes)', $volumeWithWaste, 'm³', 3),
                'cement_bags' => self::metric('Ciment (sacs de 50 kg)', $cementBags, 'sacs', 0),
                'sand' => self::metric('Sable', $volumeWithWaste * 0.4, 'm³', 3),
                'gravel' => self::metric('Gravier', $volumeWithWaste * 0.8, 'm³', 3),
                'dosage' => self::metric('Dosage de ciment utilisé', $dosage, 'kg/m³', 0),
                'waste' => self::metric('Marge de pertes', $waste, '%', 0),
            ],
        ];
    }

    private static function metric(string $label, float|int $value, string $unit, int $decimals): array
    {
        return ['label' => $label, 'value' => $value, 'unit' => $unit, 'decimals' => $decimals];
    }

    private static function number(array $input, string $key, string $label, float $minimum, float $maximum): float
    {
        $value = $input[$key] ?? null;
        if (!\is_scalar($value) || !\is_numeric($value)) {
            throw new \InvalidArgumentException($label . ' doit être un nombre valide.');
        }
        $number = (float) $value;
        if (!is_finite($number) || $number < $minimum || $number > $maximum) {
            throw new \InvalidArgumentException($label . ' est hors des limites autorisées.');
        }
        return $number;
    }

    private static function integer(array $input, string $key, string $label, int $minimum, int $maximum): int
    {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < $minimum || $value > $maximum) {
            throw new \InvalidArgumentException($label . ' doit être un entier dans les limites autorisées.');
        }
        return $value;
    }
}
