<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->after('id');
            $table->string('revision', 10)->after('item_name');
            $table->float('length_per_roll')->nullable()->after('width');
            $table->string('plastic_type')->default('PE')->after('length_per_roll');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'revision', 'length_per_roll', 'plastic_type']);
        });
    }
};
