<?php

use App\Models\Asset;
use App\Models\User;
use App\Services\NumberingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('license_tag')->constrained()->nullOnDelete();
        });

        $codedCompanies = DB::table('companies')->whereNotNull('code')->where('code', '!=', '');
        $onlyCompanyId = (clone $codedCompanies)->count() === 1 ? $codedCompanies->value('id') : null;

        DB::table('licenses')->select('id', 'license_tag', 'purchase_date', 'created_at')->orderBy('id')
            ->chunkById(500, function ($licenses) use ($onlyCompanyId) {
                foreach ($licenses as $license) {
                    $seat = DB::table('license_seats')->where('license_id', $license->id)->orderBy('id')->first();
                    $companyId = match ($seat?->assigned_to_type) {
                        User::class => DB::table('users')->where('id', $seat->assigned_to_id)->value('company_id'),
                        Asset::class => DB::table('assets')->join('departments', 'departments.id', '=', 'assets.department_id')
                            ->where('assets.id', $seat->assigned_to_id)->value('departments.company_id'),
                        default => null,
                    };

                    $companyId ??= $onlyCompanyId;

                    $companyCode = $companyId ? DB::table('companies')->where('id', $companyId)->value('code') : null;
                    $companyCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $companyCode)) ?: 'UNK';
                    $dateCode = Carbon::parse($license->purchase_date ?: $license->created_at ?: now())->format('ymd');

                    $updates = ['company_id' => $companyId];
                    if (preg_match('/^LIC-\d+$/', (string) $license->license_tag)) {
                        $updates['license_tag'] = app(NumberingService::class)->next(
                            'license_tag', $companyCode.'/LIC/'.substr($dateCode, 0, 2),
                            'licenses', 'license_tag', $companyCode.'/LIC/'.$dateCode.'/',
                            $companyCode.'/LIC/'.substr($dateCode, 0, 2)
                        );
                    }

                    DB::table('licenses')->where('id', $license->id)->update($updates);
                }
            });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
        });
    }
};
