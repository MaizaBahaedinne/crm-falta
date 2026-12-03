<?php

declare(strict_types=1);

/*
 * Frontières de l'architecture modulaire (ARCHITECTURE.md §2.2) :
 *   Modules -> Core   : autorisé
 *   Module  -> Module : interdit (contrats ou événements uniquement)
 *   Core    -> Modules: interdit
 * Les règles inter-modules seront ajoutées avec les premiers modules (phase 2).
 */

arch('le Core ne dépend jamais des modules métier')
    ->expect('App\Core')
    ->not->toUse('App\Modules');

arch('le Core et les Modules utilisent le typage strict')
    ->expect(['App\Core', 'App\Modules'])
    ->toUseStrictTypes();

arch('pas de fonctions de debug dans le code applicatif')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
