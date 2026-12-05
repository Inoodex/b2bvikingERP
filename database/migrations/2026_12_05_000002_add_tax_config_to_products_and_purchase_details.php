<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'tax_id')) {
                $table->foreignId('tax_id')->nullable()->after('transport_cost')->constrained('taxes')->nullOnDelete();
            }
            if (!Schema::hasColumn('products', 'tax_type')) {
                $table->string('tax_type', 20)->default('flat')->after('tax_id');
            }
            if (!Schema::hasColumn('products', 'tax_rate')) {
                $table->decimal('tax_rate', 10, 2)->default(0)->after('tax_type');
            }
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_details', 'tax_id')) {
                $table->foreignId('tax_id')->nullable()->after('raw_material_cost')->constrained('taxes')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchase_details', 'tax_type')) {
                $table->string('tax_type', 20)->default('flat')->after('tax_id');
            }
            if (!Schema::hasColumn('purchase_details', 'tax_rate')) {
                $table->decimal('tax_rate', 10, 2)->default(0)->after('tax_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'tax_id')) {
                $table->dropConstrainedForeignId('tax_id');
            }
            if (Schema::hasColumn('products', 'tax_type')) {
                $table->dropColumn('tax_type');
            }
            if (Schema::hasColumn('products', 'tax_rate')) {
                $table->dropColumn('tax_rate');
            }
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_details', 'tax_id')) {
                $table->dropConstrainedForeignId('tax_id');
            }
            if (Schema::hasColumn('purchase_details', 'tax_type')) {
                $table->dropColumn('tax_type');
            }
            if (Schema::hasColumn('purchase_details', 'tax_rate')) {
                $table->dropColumn('tax_rate');
            }
        });
    }
};

