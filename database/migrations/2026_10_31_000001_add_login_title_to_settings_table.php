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
            $table->string('login_title')->after('subtitle')->nullable()->comment('Giriş ekranının büyük başlığı; boşsa temanın theme.json defaults değeri, o da yoksa title kullanılır. Açıklama subtitle kolonundan gelir');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table)
        {
            $table->dropColumn('login_title');
        });
    }
};
