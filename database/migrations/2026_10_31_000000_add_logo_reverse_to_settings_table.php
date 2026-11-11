<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table)
        {
            $table->string('logo_reverse')->after('logo')->nullable()->comment('Koyu zeminde kullanılan logo; temanın theme.json settings alanında bildirilirse ayarlarda görünür, boşsa logo kullanılır');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table)
        {
            $table->dropColumn('logo_reverse');
        });
    }
};
