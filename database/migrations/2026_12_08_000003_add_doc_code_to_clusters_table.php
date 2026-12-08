<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clusters') && !Schema::hasColumn('clusters', 'doc_code')) {
            Schema::table('clusters', function (Blueprint $table) {
                $table->string('doc_code', 15)->nullable()->after('code');
            });

            // Auto-populate doc_code dari clusters.code (contoh: CLS-BGR -> BGR)
            $clusters = DB::table('clusters')->get();
            foreach ($clusters as $cls) {
                $raw = strtoupper(trim((string) ($cls->code ?? '')));
                $clean = preg_replace('/^(CLS|CLUSTER)[-_]?/i', '', $raw);
                $clean = preg_replace('/[^A-Z0-9]/', '', (string) $clean);
                if ($clean === '') {
                    $clean = 'CL' . $cls->id;
                }
                DB::table('clusters')->where('id', $cls->id)->update([
                    'doc_code' => substr($clean, 0, 10),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clusters') && Schema::hasColumn('clusters', 'doc_code')) {
            Schema::table('clusters', function (Blueprint $table) {
                $table->dropColumn('doc_code');
            });
        }
    }
};
