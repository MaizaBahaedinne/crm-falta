<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use RuntimeException;

/** Valeur d'une ligne impossible à interpréter (ligne rejetée). */
final class RowError extends RuntimeException
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(public readonly array $messages)
    {
        parent::__construct(implode(' ', $messages));
    }
}
