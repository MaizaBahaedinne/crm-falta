<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use App\Models\User;
use App\Modules\CRM\Import\Importers\ClientImporter;
use App\Modules\CRM\Import\Importers\Importer;
use App\Modules\CRM\Import\Importers\LeadImporter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Types de données importables. */
final class ImportRegistry
{
    /** @var array<string, class-string<Importer>> */
    private const IMPORTERS = [
        'clients' => ClientImporter::class,
        'leads' => LeadImporter::class,
    ];

    public static function make(string $entity): Importer
    {
        $class = self::IMPORTERS[$entity] ?? throw new NotFoundHttpException('Type d\'import inconnu.');

        return new $class;
    }

    /** @return list<string> */
    public static function entities(): array
    {
        return array_keys(self::IMPORTERS);
    }

    /**
     * Types que l'utilisateur peut importer dans l'agence courante.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function availableFor(User $user): array
    {
        $options = [];

        foreach (self::entities() as $entity) {
            $importer = self::make($entity);

            if ($user->can($importer->createPermission())) {
                $options[] = ['value' => $entity, 'label' => $importer->label()];
            }
        }

        return $options;
    }
}
