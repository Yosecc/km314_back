<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interesteds', function (Blueprint $table) {
            $table->boolean('is_rental')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('interesteds', function (Blueprint $table) {
            $table->dropColumn('is_rental');
        });
    }
};
