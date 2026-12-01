<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispense_request_opinions', function (Blueprint $table) {
            $table->enum('opinion_type', [
                'favorable',
                'unfavorable',
                'conditional',
            ])->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('dispense_request_opinions')
            ->where('opinion_type', 'conditional')->exists()) {
            throw new RuntimeException('Des avis conditionnels existent encore.');
        }

        Schema::table('dispense_request_opinions', function (Blueprint $table) {
            $table->enum('opinion_type', [
                'favorable',
                'unfavorable',
            ])->nullable()->change();
        });
    }
};
