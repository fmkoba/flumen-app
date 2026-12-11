<?php

namespace App\Models;

use DomainException;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use ZipArchive;

class SpoWorkbook
{
    private const int MAX_PART_BYTES = 4 * 1024 * 1024;

    private const int MAX_WORKBOOK_BYTES = 24 * 1024 * 1024;

    private const int DECIMAL_SCALE = 1_000_000_000_000;

    /** @return array{rows: list<array<string, string>>, total_cents: int} */
    public function read(string $filename): array
    {
        $zip = new ZipArchive;

        if ($zip->open($filename, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Selecione um arquivo XLSX válido.');
        }

        try {
            $this->checkArchive($zip);
            $types = $this->xml($zip, '[Content_Types].xml', 'Types');
            $type = $types->evaluate('string(/*/*[local-name()="Override"][@PartName="/xl/workbook.xml"]/@ContentType)');
            if ($type !== 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml') {
                throw new DomainException('Selecione uma pasta de trabalho XLSX sem macros.');
            }

            $sharedStrings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $strings = $this->xml($zip, 'xl/sharedStrings.xml', 'sst');
                foreach ($strings->query('/*/*[local-name()="si"]') as $entry) {
                    $sharedStrings[] = $this->normalizeText($this->richText($strings, $entry));
                }
            }

            $result = null;
            foreach ($this->worksheetPaths($zip) as $path) {
                $sheet = $this->xml($zip, $path, 'worksheet');
                $parsed = $this->readSheet($sheet, $sharedStrings);
                if ($parsed === null) {
                    continue;
                }

                if ($result !== null) {
                    throw new DomainException('O arquivo deve conter apenas uma aba com as colunas da Planilha SPO.');
                }

                $result = $parsed;
            }

            return $result ?? throw new DomainException('A planilha precisa conter as sete colunas da Planilha SPO.');
        } finally {
            $zip->close();
        }
    }

    private function checkArchive(ZipArchive $zip): void
    {
        $bytes = 0;

        if ($zip->numFiles > 512) {
            throw new DomainException('O arquivo XLSX tem partes demais.');
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if ($entry === false || ($bytes += $entry['size']) > self::MAX_WORKBOOK_BYTES) {
                throw new DomainException('O conteúdo descompactado do XLSX excede o limite aceito.');
            }
        }
    }

    private function xml(ZipArchive $zip, string $path, string $root): DOMXPath
    {
        $entry = $zip->statName($path);
        if ($entry === false || $entry['size'] === 0 || $entry['size'] > self::MAX_PART_BYTES) {
            throw new DomainException('Uma parte do XLSX está ausente ou excede o limite aceito.');
        }

        $xml = $zip->getFromIndex($entry['index'], self::MAX_PART_BYTES + 1);
        $document = new DOMDocument;
        if ($xml === false || strlen($xml) !== $entry['size']
            || ! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT)
            || $document->doctype !== null || $document->documentElement?->localName !== $root) {
            throw new DomainException('O conteúdo do arquivo XLSX está inválido.');
        }

        return new DOMXPath($document);
    }

    /** @return list<string> */
    private function worksheetPaths(ZipArchive $zip): array
    {
        $workbook = $this->xml($zip, 'xl/workbook.xml', 'workbook');
        $relationships = $this->xml($zip, 'xl/_rels/workbook.xml.rels', 'Relationships');
        $paths = [];

        foreach ($relationships->query('/*/*[local-name()="Relationship"]') as $relation) {
            $target = $relation->getAttribute('Target');
            $path = str_starts_with($target, '/') ? substr($target, 1) : 'xl/'.$target;
            if ($relation->getAttribute('TargetMode') !== 'External'
                && str_ends_with($relation->getAttribute('Type'), '/worksheet')
                && preg_match('~\Axl/worksheets/[\w.-]+\.xml\z~D', $path)) {
                $paths[$relation->getAttribute('Id')] = $path;
            }
        }

        $worksheets = [];
        foreach ($workbook->query('/*/*[local-name()="sheets"]/*[local-name()="sheet"]') as $sheet) {
            $id = $workbook->evaluate('string(@*[local-name()="id"])', $sheet);
            if (isset($paths[$id])) {
                $worksheets[] = $paths[$id];
            }
        }

        if (count($worksheets) > 30) {
            throw new DomainException('O arquivo XLSX tem abas demais.');
        }

        return $worksheets;
    }

    /** @param list<string> $strings
     * @return array{rows: list<array<string, string>>, total_cents: int}|null
     */
    private function readSheet(DOMXPath $sheet, array $strings): ?array
    {
        $columns = null;
        $rows = [];
        $seen = [];
        $items = 0;
        $wholeTotal = 0;
        $fractionTotal = 0;
        $rowBytes = 0;

        foreach ($sheet->query('/*/*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
            $cells = [];
            foreach ($sheet->query('./*[local-name()="c"]', $row) as $cell) {
                if (preg_match('/\A([A-Z]{1,3})[1-9][0-9]*\z/', $cell->getAttribute('r'), $match)) {
                    $cells[$match[1]] = $this->cell($sheet, $cell, $strings);
                }
            }

            if ($columns === null) {
                $columns = $this->headerColumns($cells);

                continue;
            }

            $values = array_map(fn (string $column): array => $cells[$column] ?? ['', ''], $columns);
            [$classification, $description, $priceCode, $unit, $quantity, $unitPrice, $total] = array_column($values, 0);
            if (! preg_match('/\A[0-9]{8}\z/', $classification)) {
                if ($values[0][1] === 'n' && preg_match('/\A[0-9]{1,7}\z/', $classification)) {
                    $classification = str_pad($classification, 8, '0', STR_PAD_LEFT);
                } elseif ($priceCode === '' && $unit === '' && $quantity === '' && $unitPrice === '') {
                    continue;
                } else {
                    throw new DomainException('Classificação inválida na linha '.$row->getAttribute('r').'.');
                }
            }

            if (isset($seen[$classification]) || count($rows) >= 20_000 || $description === '' || mb_strlen($description) > 6000) {
                throw new DomainException('Confira a classificação e a descrição na linha '.$row->getAttribute('r').'.');
            }

            $rowBytes += array_sum(array_map(strlen(...), array_column($values, 0))) + 150;
            if ($rowBytes > 8 * 1024 * 1024) {
                throw new DomainException('A relação de itens importada excede o limite aceito.');
            }

            $seen[$classification] = true;
            $record = ['classification' => $classification, 'description' => $description];
            if (implode('', [$priceCode, $unit, $quantity, $unitPrice, $total]) !== '') {
                if ($priceCode === '' || mb_strlen($priceCode) > 80 || $unit === '' || mb_strlen($unit) > 30
                    || in_array('e', array_column($values, 1), true)) {
                    throw new DomainException('Item incompleto ou inválido na linha '.$row->getAttribute('r').'.');
                }

                [$quantityWhole, $quantityFraction] = $this->decimal($values[4], $classification);
                [$priceWhole, $priceFraction] = $this->decimal($values[5], $classification);
                [$totalWhole, $totalFraction] = $this->decimal($values[6], $classification);
                $record += [
                    'price_code' => $priceCode,
                    'unit' => $unit,
                    'quantity' => $this->decimalString($quantityWhole, $quantityFraction),
                    'unit_price' => $this->decimalString($priceWhole, $priceFraction),
                    'total' => $this->decimalString($totalWhole, $totalFraction),
                ];
                $items++;
                $wholeTotal += $totalWhole;
                $fractionTotal += $totalFraction;
            }

            $rows[] = $record;
        }

        if ($columns === null) {
            return null;
        }

        if ($items === 0) {
            throw new DomainException('Nenhum item contratual com valor foi encontrado na Planilha SPO.');
        }

        $cents = $wholeTotal * 100 + intdiv($fractionTotal + 5_000_000_000, 10_000_000_000);
        if ($cents > 100_000_000_000_000) {
            throw new DomainException('O valor contratual excede o limite do sistema.');
        }

        return ['rows' => $rows, 'total_cents' => $cents];
    }

    /** @param array<string, array{string, string}> $cells
     * @return list<string>|null
     */
    private function headerColumns(array $cells): ?array
    {
        $headers = [
            ['classificacao'], ['descricao'], ['npreco', 'nopreco', 'nropreco', 'numerodopreco', 'numeropreco'],
            ['unidade'], ['quantidade'], ['precounitario'], ['valortotal'],
        ];
        $keys = [];

        foreach ($cells as $column => [$value]) {
            $key = preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($value)));
            $keys[$key][] = $column;
        }

        $columns = [];
        foreach ($headers as $aliases) {
            $matching = array_merge(...array_map(fn (string $alias): array => $keys[$alias] ?? [], $aliases));
            if (count($matching) !== 1) {
                return null;
            }
            $columns[] = $matching[0];
        }

        return $columns;
    }

    /** @param list<string> $strings
     * @return array{string, string}
     */
    private function cell(DOMXPath $xpath, DOMElement $cell, array $strings): array
    {
        $type = $cell->getAttribute('t') ?: 'n';
        $value = $xpath->evaluate('string(./*[local-name()="v"])', $cell);
        if ($type === 's') {
            if (! ctype_digit($value) || ! isset($strings[(int) $value])) {
                throw new DomainException('Uma célula usa um texto inválido no XLSX.');
            }

            return [$strings[(int) $value], $type];
        }

        $text = match ($type) {
            'inlineStr' => $this->richText($xpath, $xpath->query('./*[local-name()="is"]', $cell)->item(0) ?? $cell),
            default => $value,
        };

        return [$this->normalizeText($text), $type];
    }

    private function normalizeText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function richText(DOMXPath $xpath, DOMElement $node): string
    {
        $text = '';
        foreach ($xpath->query('./*[local-name()="t"] | ./*[local-name()="r"]/*[local-name()="t"]', $node) as $part) {
            $text .= $part->textContent;
        }

        return $text;
    }

    /** @param array{string, string} $cell
     * @return array{int, int}
     */
    private function decimal(array $cell, string $classification): array
    {
        [$value, $type] = $cell;
        $message = 'Confira a quantidade, o preço e o total do item '.$classification.'.';

        if ($type === 'n' && strlen($value) <= 60 && preg_match('/\A([0-9]+)(?:\.([0-9]*))?(?:[eE]([+-]?[0-9]{1,2}))?\z/', $value, $match)) {
            $digits = $match[1].($match[2] ?? '');
            $position = strlen($match[1]) + (int) ($match[3] ?? 0);
            $digits = str_repeat('0', max(0, -$position)).$digits;
            $position = max(0, $position);
            $digits = str_pad($digits, $position + 13, '0');
            $whole = substr($digits, 0, $position);
            $fraction = (int) substr($digits, $position, 12) + (int) ($digits[$position + 12] >= '5');
        } elseif (in_array($type, ['s', 'inlineStr', 'str'], true) && strlen($value) <= 40
            && preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)(?:,([0-9]{1,12}))?\z/', $value, $match)) {
            $whole = str_replace('.', '', explode(',', $value, 2)[0]);
            $fraction = (int) str_pad($match[1] ?? '', 12, '0');
        } else {
            throw new DomainException($message);
        }

        if (strlen(ltrim($whole, '0')) > 13) {
            throw new DomainException($message);
        }

        $whole = (int) $whole + intdiv($fraction, self::DECIMAL_SCALE);
        $fraction %= self::DECIMAL_SCALE;

        if ($whole > self::DECIMAL_SCALE || ($whole === self::DECIMAL_SCALE && $fraction !== 0)) {
            throw new DomainException($message);
        }

        return [$whole, $fraction];
    }

    private function decimalString(int $whole, int $fraction): string
    {
        return $fraction === 0 ? (string) $whole : $whole.'.'.rtrim(str_pad((string) $fraction, 12, '0', STR_PAD_LEFT), '0');
    }
}
