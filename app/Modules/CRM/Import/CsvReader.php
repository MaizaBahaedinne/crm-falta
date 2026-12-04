<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use Generator;
use RuntimeException;

/**
 * Lecture tolérante d'un fichier CSV, sans dépendance :
 * - encodage détecté (UTF-8, sinon Windows-1252 — export Excel français) ;
 * - BOM retiré ;
 * - séparateur détecté (; , tabulation |) sur la ligne d'en-tête ;
 * - lignes entièrement vides ignorées.
 */
final class CsvReader
{
    public const DELIMITERS = [';', ',', "\t", '|'];

    private function __construct(
        public readonly string $path,
        public readonly string $delimiter,
        public readonly string $encoding,
    ) {}

    public static function open(string $path, ?string $delimiter = null, ?string $encoding = null): self
    {
        if (! is_readable($path)) {
            throw new RuntimeException('Fichier illisible.');
        }

        $sample = (string) file_get_contents($path, false, null, 0, 65536);
        $encoding ??= self::detectEncoding($sample);
        $delimiter ??= self::detectDelimiter(self::toUtf8(self::firstLine($sample), $encoding));

        return new self($path, $delimiter, $encoding);
    }

    /**
     * En-têtes (première ligne), nettoyés et rendus uniques.
     *
     * @return list<string>
     */
    public function headers(): array
    {
        foreach ($this->rawRows() as $row) {
            $headers = [];

            foreach ($row as $i => $value) {
                $label = trim($value) !== '' ? trim($value) : 'Colonne '.($i + 1);
                $base = $label;
                $n = 2;

                while (in_array($label, $headers, true)) {
                    $label = "{$base} ({$n})";
                    $n++;
                }

                $headers[] = $label;
            }

            return $headers;
        }

        return [];
    }

    /**
     * Lignes de données (après l'en-tête), indexées par numéro de ligne
     * du fichier (en-tête = ligne 1).
     *
     * @return Generator<int, list<string>>
     */
    public function rows(): Generator
    {
        $line = 0;

        foreach ($this->rawRows() as $row) {
            $line++;

            if ($line === 1) {
                continue;
            }

            if (implode('', array_map('trim', $row)) === '') {
                continue;
            }

            yield $line => $row;
        }
    }

    public function count(): int
    {
        $count = 0;

        foreach ($this->rows() as $_) {
            $count++;
        }

        return $count;
    }

    /**
     * @return list<list<string>>
     */
    public function sample(int $limit = 5): array
    {
        $rows = [];

        foreach ($this->rows() as $row) {
            $rows[] = $row;

            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function rawRows(): Generator
    {
        $handle = fopen($this->path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Fichier illisible.');
        }

        try {
            $first = true;

            while (($row = fgetcsv($handle, null, $this->delimiter, '"', '')) !== false) {
                if ($row === [null]) {
                    continue; // ligne vide
                }

                $values = array_map(fn ($v) => self::toUtf8((string) $v, $this->encoding), $row);

                if ($first) {
                    $values[0] = self::stripBom($values[0]);
                    $first = false;
                }

                yield $values;
            }
        } finally {
            fclose($handle);
        }
    }

    private static function detectEncoding(string $sample): string
    {
        // Un échantillon tronqué peut couper un caractère multi-octets.
        $sample = substr($sample, 0, strlen($sample) - (strlen($sample) >= 65536 ? 4 : 0));

        return mb_check_encoding($sample, 'UTF-8') ? 'UTF-8' : 'Windows-1252';
    }

    private static function detectDelimiter(string $line): string
    {
        $best = ';';
        $bestCount = 0;

        foreach (self::DELIMITERS as $delimiter) {
            $count = count(str_getcsv($line, $delimiter, '"', '')) - 1;

            if ($count > $bestCount) {
                $best = $delimiter;
                $bestCount = $count;
            }
        }

        return $best;
    }

    private static function firstLine(string $sample): string
    {
        return self::stripBom(strtok($sample, "\r\n") ?: '');
    }

    private static function stripBom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }

    private static function toUtf8(string $value, string $encoding): string
    {
        return $encoding === 'UTF-8' ? $value : (string) mb_convert_encoding($value, 'UTF-8', $encoding);
    }
}
