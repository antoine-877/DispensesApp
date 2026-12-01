<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispense_requests', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'submitted',
                'incomplete',
                'awaiting_opinion',
                'awaiting_decision',
                'accepted',
                'refused',
            ])->default('draft')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('dispense_requests')->where('status', 'draft')->exists()) {
            throw new RuntimeException('Des brouillons existent encore.');
        }

        Schema::table('dispense_requests', function (Blueprint $table) {
            $table->enum('status', [
                'submitted',
                'incomplete',
                'awaiting_opinion',
                'awaiting_decision',
                'accepted',
                'refused',
            ])->default('submitted')->change();
        });
    }
};
