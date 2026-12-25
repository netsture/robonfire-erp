<?php

namespace App\Http\Controllers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

abstract class Controller
{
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
}
