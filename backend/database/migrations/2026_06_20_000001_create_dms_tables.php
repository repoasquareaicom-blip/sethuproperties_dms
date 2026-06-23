<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('status')->default('active');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('project_modules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('sub_modules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_module_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('folders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('folders')->cascadeOnDelete();
            $t->string('name');
            $t->string('path_cache')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('project_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_module_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('sub_module_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('status')->default('New');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->date('due_date')->nullable();
            $t->timestamps();
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('project_module_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('sub_module_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('original_name');
            $t->string('path');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->string('status')->default('active');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('document_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->string('topic')->default('general');
            $t->text('body');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['chat_messages','document_comments','documents','project_actions','folders','sub_modules','project_modules','projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
