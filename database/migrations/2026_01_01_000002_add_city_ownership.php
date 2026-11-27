<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 32)->nullable()->unique();
            $table->boolean('is_admin')->default(false);
        });

        foreach (DB::table('users')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['username' => 'user-'.$id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 32)->nullable(false)->change();
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
        });

        $cityIds = DB::table('cities')->orderBy('id')->pluck('id');
        $ownerIds = DB::table('users')->orderBy('id')->pluck('id')->all();

        if ($cityIds->isNotEmpty() && $ownerIds === []) {
            $ownerIds[] = DB::table('users')->insertGetId([
                'name' => 'Владелец архива',
                'username' => 'legacy-cities',
                'email' => 'legacy@portugal.test',
                'password' => Hash::make(Str::random(48)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($cityIds as $index => $cityId) {
            $ownerId = $ownerIds[$index % count($ownerIds)];
            DB::table('cities')->where('id', $cityId)->update(['user_id' => $ownerId]);
        }

        Schema::table('cities', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'is_admin']);
        });
    }
};
