<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('documents') && ! Schema::hasColumn('documents', 'version_number')) {
            Schema::table('documents', function (Blueprint $table) {
                $table->unsignedInteger('version_number')->default(1)->after('status');
            });
        }

        if (! Schema::hasTable('document_versions')) {
            Schema::create('document_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->string('original_name');
                $table->string('path');
                $table->string('mime')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['document_id', 'version_number']);
            });
        }

        if (Schema::hasTable('documents') && Schema::hasTable('document_versions')) {
            $documents = DB::table('documents')->whereNotNull('path')->get();
            foreach ($documents as $document) {
                DB::table('document_versions')->updateOrInsert(
                    ['document_id' => $document->id, 'version_number' => $document->version_number ?? 1],
                    [
                        'original_name' => $document->original_name ?: $document->title,
                        'path' => $document->path,
                        'mime' => $document->mime,
                        'size' => $document->size ?? 0,
                        'uploaded_by' => $document->uploaded_by,
                        'created_at' => $document->created_at,
                        'updated_at' => $document->updated_at,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
