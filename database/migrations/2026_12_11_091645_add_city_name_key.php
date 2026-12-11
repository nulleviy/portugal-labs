<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->string('name_key', 300)->nullable()->unique();
        });

        DB::table('cities')->select('id', 'name')->chunkById(100, function ($cities) {
            foreach ($cities as $city) {
                $name = preg_replace('/\s+/u', ' ', $city->name) ?? $city->name;
                $key = mb_convert_case(trim($name), MB_CASE_FOLD, 'UTF-8');

                // Сохраняем старые совпадающие записи. Только первая получает уникальный ключ.
                if (! DB::table('cities')->where('name_key', $key)->exists()) {
                    DB::table('cities')->where('id', $city->id)->update(['name_key' => $key]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropUnique(['name_key']);
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->dropColumn('name_key');
        });
    }
};
