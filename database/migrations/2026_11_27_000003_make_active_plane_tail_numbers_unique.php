<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX planes_active_tail_number_unique ON planes (tail_number) WHERE deleted_at IS NULL');

        Schema::table('planes', function (Blueprint $table) {
            $table->dropUnique(['tail_number']);
        });
    }

    public function down(): void
    {
        Schema::table('planes', function (Blueprint $table) {
            $table->unique('tail_number');
            $table->dropUnique('planes_active_tail_number_unique');
        });
    }
};
