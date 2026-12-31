<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

abstract class Controller
{
    /**
     * Build uppercase prefix initials from the first two words of a firm's name.
     */
    protected function getFirmInitials(int $firmId, string $fallback = 'CO'): string
    {
        $firm = Firm::find($firmId);
        if (!$firm || trim((string) $firm->name) === '') {
            return $fallback;
        }

        preg_match_all('/[A-Za-z0-9]+/', $firm->name, $wordMatches);
        $words = $wordMatches[0] ?? [];

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }

        if (count($words) === 1) {
            return strtoupper(substr($words[0], 0, 2));
        }

        return $fallback;
    }

    /**
     * Generate the next firm-scoped yearly sequence code (e.g., SE-2026-00001 or RSE-2026-00001).
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    protected function generateFirmYearlyCode(string $modelClass, string $column, int $firmId, string $prefixModifier = '', string $fallbackInitials = 'CO'): string
    {
        $year = now()->timezone('Asia/Kolkata')->format('Y');
        $prefix = $prefixModifier . $this->getFirmInitials($firmId, $fallbackInitials) . '-' . $year . '-';

        $lastRecord = $modelClass::where('firm_id', $firmId)
            ->where($column, 'LIKE', $prefix . '%')
            ->orderByRaw("CAST(SUBSTRING_INDEX({$column}, '-', -1) AS UNSIGNED) DESC")
            ->first();

        $maxSeq = 0;
        if ($lastRecord && preg_match('/-(\d+)$/', (string) $lastRecord->{$column}, $matches)) {
            $maxSeq = (int) $matches[1];
        }

        $nextSeq = $maxSeq + 1;

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
            $exists = $modelClass::where('firm_id', $firmId)->where($column, $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }
    /**
     * Ensure project_name allows NULL and has no unique index blocking duplicate or empty values.
     */
    protected function ensureOptionalProjectNameSchema(string $tableName): void
    {
        try {
            $cols = Schema::getColumns($tableName);
            $projCol = collect($cols)->firstWhere('name', 'project_name');
            if ($projCol && empty($projCol['nullable'])) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('project_name')->nullable()->change();
                });
            }

            $indexes = Schema::getIndexes($tableName);
            $uniqueProjectIndexes = collect($indexes)->filter(function ($idx) {
                return !empty($idx['unique'])
                    && empty($idx['primary'])
                    && in_array('project_name', $idx['columns'] ?? [], true);
            });

            if ($uniqueProjectIndexes->isNotEmpty()) {
                $droppingNames = $uniqueProjectIndexes->pluck('name')->all();
                $needsFirmIndex = $uniqueProjectIndexes->contains(
                    fn ($idx) => ($idx['columns'][0] ?? null) === 'firm_id'
                );

                // Keep a supporting index on firm_id if dropping a composite unique index that starts with firm_id.
                if ($needsFirmIndex) {
                    $hasOtherFirmIndex = collect($indexes)->contains(
                        fn ($idx) => !in_array($idx['name'], $droppingNames, true)
                            && ($idx['columns'][0] ?? null) === 'firm_id'
                    );
                    if (!$hasOtherFirmIndex) {
                        Schema::table($tableName, function (Blueprint $table) {
                            $table->index('firm_id');
                        });
                    }
                }

                Schema::table($tableName, function (Blueprint $table) use ($uniqueProjectIndexes) {
                    foreach ($uniqueProjectIndexes as $idx) {
                        $table->dropUnique($idx['name']);
                    }
                });
            }
        } catch (\Throwable $e) {
            // Ignore if schema check/alter is unsupported
        }
    }

    /**
     * Repair product_id foreign keys pointing to a renamed/backup products table instead of products.
     */
    protected function ensureValidProductForeignKey(string $tableName): void
    {
        try {
            $foreignKeys = Schema::getForeignKeys($tableName);
            $staleProductFks = collect($foreignKeys)->filter(function ($fk) {
                return in_array('product_id', $fk['columns'] ?? [], true)
                    && ($fk['foreign_table'] ?? '') !== 'products'
                    && !empty($fk['name']);
            });

            if ($staleProductFks->isEmpty()) {
                return;
            }

            Schema::table($tableName, function (Blueprint $table) use ($staleProductFks) {
                foreach ($staleProductFks as $fk) {
                    $table->dropForeign($fk['name']);
                }
            });

            try {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
                });
            } catch (\Throwable $e) {
                // Keep stale FK removed even if legacy orphan rows prevent re-adding the constraint
            }
        } catch (\Throwable $e) {
            // Ignore if schema check/alter is unsupported
        }
    }
}
