<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('billing_type')->nullable()->after('ai_tone');
            $table->string('legal_name')->nullable()->after('billing_type');
            $table->string('tax_number')->nullable()->after('legal_name');
            $table->string('tax_office')->nullable()->after('tax_number');
            $table->string('billing_address')->nullable()->after('tax_office');
            $table->string('billing_city')->nullable()->after('billing_address');
            $table->string('billing_district')->nullable()->after('billing_city');
            $table->string('billing_postal_code')->nullable()->after('billing_district');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'billing_type',
                'legal_name',
                'tax_number',
                'tax_office',
                'billing_address',
                'billing_city',
                'billing_district',
                'billing_postal_code',
            ]);
        });
    }
};
