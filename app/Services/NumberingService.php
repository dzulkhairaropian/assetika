<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NumberingService
{
    /** Reserve a number for an existing, uniquely indexed business identifier. */
    public function next(string $target, string $scope, string $table, string $column, string $prefix, ?string $legacyPrefix = null, int $digits = 3): string
    {
        return DB::transaction(function () use ($target, $scope, $table, $column, $prefix, $legacyPrefix, $digits) {
            DB::table('numbering_sequences')->insertOrIgnore([
                'target' => $target,
                'scope_key' => $scope,
                'last_sequence' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $counter = DB::table('numbering_sequences')
                ->where('target', $target)
                ->where('scope_key', $scope)
                ->lockForUpdate()
                ->first();

            $next = (int) $counter->last_sequence + 1;
            if ($counter->last_sequence === 0) {
                $next = max($next, $this->legacyMaximum($table, $column, $legacyPrefix ?? $prefix) + 1);
            }

            do {
                $candidate = $prefix.str_pad((string) $next, $digits, '0', STR_PAD_LEFT);
                if (! DB::table($table)->where($column, $candidate)->exists()) {
                    break;
                }
                $next++;
            } while (true);

            DB::table('numbering_sequences')
                ->where('id', $counter->id)
                ->update(['last_sequence' => $next, 'updated_at' => now()]);

            return $candidate;
        }, 3);
    }

    private function legacyMaximum(string $table, string $column, string $prefix): int
    {
        $maximum = 0;
        DB::table($table)->whereNotNull($column)->select($column)->orderBy('id')->chunk(500, function ($rows) use ($column, $prefix, &$maximum) {
            foreach ($rows as $row) {
                $value = (string) $row->{$column};
                if (! Str::startsWith($value, $prefix)) {
                    continue;
                }
                $separator = max((int) strrpos($value, '/'), (int) strrpos($value, '-'));
                $suffix = substr($value, $separator + 1);
                if (strlen($suffix) >= 3 && ctype_digit($suffix)) {
                    $maximum = max($maximum, (int) $suffix);
                }
            }
        });

        return $maximum;
    }
}
