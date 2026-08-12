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
            // SKU ফিল্ড - ইউনিক এবং নালেবল
            $table->string('sku')->unique()->nullable()->after('barcode');
            
            // Cost Price ফিল্ড - ডেসিমাল টাইপ
            $table->decimal('cost_price', 10, 2)->nullable()->after('price');
            
            // Profit/Loss হিসাব করার জন্য মিনি কলাম (অপশনাল)
            $table->decimal('profit_margin', 10, 2)->nullable()->after('cost_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sku', 'cost_price', 'profit_margin']);
        });
    }
};