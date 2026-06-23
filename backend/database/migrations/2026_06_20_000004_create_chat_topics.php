<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('chat_topics')) {
            Schema::create('chat_topics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('status')->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
                $table->unique(['project_id', 'title']);
            });
        }

        if (Schema::hasTable('chat_messages')) {
            $topics = DB::table('chat_messages')->select('project_id', 'topic')->distinct()->get();
            foreach ($topics as $topic) {
                DB::table('chat_topics')->updateOrInsert(
                    ['project_id' => $topic->project_id, 'title' => $topic->topic ?: 'general'],
                    ['status' => 'active', 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_topics');
    }
};
