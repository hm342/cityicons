<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description', 500)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_super_admin')->default(false);
            $table->json('permissions')->nullable();
            $table->boolean('all_cities')->default(true);
            $table->timestamps();
        });

        Schema::create('city_role', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['role_id', 'city_id']);
        });

        Schema::create('city_user', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'city_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 100)->default('editor')->change();
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            $table->string('city_scope', 20)->default('inherit')->after('role_id');
        });

        // Seed system baseline roles and backfill existing users' role_id
        $now = now();
        $baselineRoles = [
            'super_admin' => [
                'name' => 'Super Admin',
                'slug' => 'super_admin',
                'description' => 'Unrestricted full control across all modules, settings, roles, and city editions.',
                'is_system' => true,
                'is_super_admin' => true,
                'permissions' => json_encode(AdminPermissions::allKeys()),
                'all_cities' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            'editor' => [
                'name' => 'Editor',
                'slug' => 'editor',
                'description' => 'Manage stories, profiles, nominations, categories, tags, partners, and magazine issues.',
                'is_system' => true,
                'is_super_admin' => false,
                'permissions' => json_encode(AdminPermissions::editorDefaults()),
                'all_cities' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            'contributor' => [
                'name' => 'Contributor',
                'slug' => 'contributor',
                'description' => 'Draft stories and prepare profile submissions without publishing or system controls.',
                'is_system' => true,
                'is_super_admin' => false,
                'permissions' => json_encode(AdminPermissions::contributorDefaults()),
                'all_cities' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($baselineRoles as $slug => $data) {
            DB::table('roles')->insert($data);
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');
            if ($roleId) {
                DB::table('users')->where('role', $slug)->update(['role_id' => $roleId]);
            }
        }

        // Remove About page from city navigation scope if seeded previously
        if (Schema::hasTable('navigation_items')) {
            DB::table('navigation_items')
                ->where('target', 'about')
                ->update(['scope' => 'national']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
            $table->dropColumn(['role_id', 'city_scope']);
        });

        Schema::dropIfExists('city_user');
        Schema::dropIfExists('city_role');
        Schema::dropIfExists('roles');
    }
};
