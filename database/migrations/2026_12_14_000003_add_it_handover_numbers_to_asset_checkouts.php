<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_checkouts', function (Blueprint $table) {
            $table->string('handover_number')->nullable()->unique();
            $table->string('return_number')->nullable()->unique();
        });

        $handoverSequences = [];
        $returnSequences = [];

        DB::table('asset_checkouts')
            ->leftJoin('assets', 'assets.id', '=', 'asset_checkouts.asset_id')
            ->leftJoin('departments', 'departments.id', '=', 'assets.department_id')
            ->leftJoin('companies', 'companies.id', '=', 'departments.company_id')
            ->select('asset_checkouts.id', 'asset_checkouts.checked_out_at', 'asset_checkouts.checked_in_at', 'asset_checkouts.created_at', 'companies.code as company_code')
            ->orderBy('asset_checkouts.id')
            ->chunkById(500, function ($checkouts) use (&$handoverSequences, &$returnSequences) {
                foreach ($checkouts as $checkout) {
                    $company = $checkout->company_code ?: 'DB';
                    $handoverDate = $checkout->checked_out_at ?: $checkout->created_at;
                    $handoverYear = (int) date('Y', strtotime($handoverDate));
                    $handoverSequence = $checkout->checked_out_at
                        ? ($handoverSequences[$handoverYear] = ($handoverSequences[$handoverYear] ?? 0) + 1)
                        : $checkout->id;
                    $values = [
                        'handover_number' => $checkout->checked_out_at
                            ? sprintf('No.%03d/IT/%s/HD/%s/%d', $handoverSequence, $company, date('m', strtotime($handoverDate)), $handoverYear)
                            : sprintf('No.LEGACY-%d/IT/%s/HD/%s/%d', $checkout->id, $company, date('m', strtotime($handoverDate)), $handoverYear),
                    ];

                    if ($checkout->checked_in_at) {
                        $returnYear = (int) date('Y', strtotime($checkout->checked_in_at));
                        $returnSequence = $returnSequences[$returnYear] = ($returnSequences[$returnYear] ?? 0) + 1;
                        $values['return_number'] = sprintf('No.%03d/IT/%s/RT/%s/%d', $returnSequence, $company, date('m', strtotime($checkout->checked_in_at)), $returnYear);
                    }

                    DB::table('asset_checkouts')->where('id', $checkout->id)->update($values);
                }
            }, 'asset_checkouts.id', 'id');
    }

    public function down(): void
    {
        Schema::table('asset_checkouts', function (Blueprint $table) {
            $table->dropColumn(['handover_number', 'return_number']);
        });
    }
};
