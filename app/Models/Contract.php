<?php

namespace App\Models;

use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['number', 'title', 'source_workbook_path', 'source_number_key', 'source_rows', 'source_total_cents'])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory;

    public const array ASSIGNMENT_ROLES = [
        'planning' => 'Planejamento',
        'inspection' => 'Fiscalização',
        'validation' => 'Validação',
    ];

    public function sourceWorkbookPath(): string
    {
        return $this->source_workbook_path ?? "contracts/{$this->getKey()}/source.xlsx";
    }

    public static function numberKey(string $number): string
    {
        $number = trim($number);
        if (preg_match('/\A(?:CT\s*)?([0-9]+)[ _.-]+([0-9]{2})\z/i', $number, $parts)) {
            return (ltrim($parts[1], '0') ?: '0').'-'.$parts[2];
        }

        return Str::lower(trim(preg_replace('/\ACT\s+/i', '', $number)));
    }

    protected function casts(): array
    {
        return [
            'source_rows' => 'array',
            'source_total_cents' => 'integer',
        ];
    }
}
