<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\{User, Project, ProjectModule, SubModule, ProjectAction, ChatMessage, Folder};

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'superadmin@dms.local'],
            ['name' => 'Super Admin', 'password' => 'password123', 'role' => 'super_admin', 'status' => true]
        );

        $p = Project::firstOrCreate(
            ['name' => 'Client Portal Revamp'],
            ['description' => 'Sample enterprise project for document workflow', 'status' => 'active', 'created_by' => $admin->id]
        );

        $m = ProjectModule::firstOrCreate(['project_id' => $p->id, 'name' => 'Requirements']);
        SubModule::firstOrCreate(['project_module_id' => $m->id, 'name' => 'Business Documents']);

        $root = Folder::firstOrCreate(
            ['project_id' => $p->id, 'parent_id' => null, 'name' => '01 Requirements'],
            ['path_cache' => '01 Requirements', 'created_by' => $admin->id]
        );
        Folder::firstOrCreate(
            ['project_id' => $p->id, 'parent_id' => $root->id, 'name' => 'Client Inputs'],
            ['path_cache' => '01 Requirements/Client Inputs', 'created_by' => $admin->id]
        );
        Folder::firstOrCreate(
            ['project_id' => $p->id, 'parent_id' => null, 'name' => '02 Designs'],
            ['path_cache' => '02 Designs', 'created_by' => $admin->id]
        );

        ProjectAction::firstOrCreate(
            ['project_id' => $p->id, 'title' => 'Collect signed requirement document'],
            ['status' => 'In Progress', 'assigned_to' => $admin->id]
        );
        ChatMessage::firstOrCreate(
            ['topic' => 'general', 'body' => 'Welcome to DMS Pro workspace.'],
            ['user_id' => $admin->id]
        );
    }
}
