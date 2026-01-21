<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('service_group_id')
                ->nullable()
                ->after('invoice_id')
                ->constrained('service_groups')
                ->nullOnDelete();

            $table->decimal('price_per_kg', 10, 2)->default(0)->after('price');
            $table->unsignedInteger('weight_g')->default(0)->after('price_per_kg');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_group_id');
            $table->dropColumn(['price_per_kg', 'weight_g']);
        });
    }
};
