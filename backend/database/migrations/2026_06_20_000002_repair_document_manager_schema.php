<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('folders')) {
            Schema::create('folders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('folders')->cascadeOnDelete();
                $table->string('name');
                $table->string('path_cache')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('documents')) {
            Schema::table('documents', function (Blueprint $table) {
                if (! Schema::hasColumn('documents', 'folder_id')) {
                    $table->foreignId('folder_id')->nullable()->after('project_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('documents', 'project_module_id')) {
                    $table->foreignId('project_module_id')->nullable()->after('folder_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('documents', 'sub_module_id')) {
                    $table->foreignId('sub_module_id')->nullable()->after('project_module_id')->constrained()->nullOnDelete();
                }
                if (! Schema::hasColumn('documents', 'original_name')) {
                    $table->string('original_name')->nullable()->after('title');
                }
                if (! Schema::hasColumn('documents', 'mime')) {
                    $table->string('mime')->nullable()->after('path');
                }
                if (! Schema::hasColumn('documents', 'size')) {
                    $table->unsignedBigInteger('size')->default(0)->after('mime');
                }
                if (! Schema::hasColumn('documents', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        // This is a non-destructive repair migration for live data.
    }
};
