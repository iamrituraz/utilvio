<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Full platform administration access'],
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Platform administrator'],
            ['name' => 'Editor', 'slug' => 'editor', 'description' => 'Content, blog, and SEO editor'],
            ['name' => 'Free User', 'slug' => 'user', 'description' => 'Registered free platform user'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            ['name' => 'Manage Tools', 'slug' => 'manage-tools', 'group_name' => 'tools'],
            ['name' => 'Manage Categories', 'slug' => 'manage-categories', 'group_name' => 'tools'],
            ['name' => 'Manage Users', 'slug' => 'manage-users', 'group_name' => 'users'],
            ['name' => 'Manage Advertisements', 'slug' => 'manage-ads', 'group_name' => 'monetization'],
            ['name' => 'Manage Affiliates', 'slug' => 'manage-affiliates', 'group_name' => 'monetization'],
            ['name' => 'Manage SEO & Blog', 'slug' => 'manage-seo', 'group_name' => 'content'],
            ['name' => 'Manage Settings', 'slug' => 'manage-settings', 'group_name' => 'system'],
            ['name' => 'View Analytics', 'slug' => 'view-analytics', 'group_name' => 'system'],
            ['name' => 'View Audit Logs', 'slug' => 'view-audit-logs', 'group_name' => 'system'],
        ];

        $permissionIds = [];
        foreach ($permissions as $permission) {
            $record = Permission::query()->updateOrCreate(['slug' => $permission['slug']], $permission);
            $permissionIds[$permission['slug']] = $record->id;
        }

        $adminRole = Role::query()->where('slug', 'admin')->first();
        if ($adminRole) {
            $adminRole->permissions()->sync(array_values($permissionIds));
        }

        $editorRole = Role::query()->where('slug', 'editor')->first();
        if ($editorRole) {
            $editorRole->permissions()->sync([
                $permissionIds['manage-tools'],
                $permissionIds['manage-categories'],
                $permissionIds['manage-seo'],
                $permissionIds['view-analytics'],
            ]);
        }
    }
}
