<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('resumes', function (Blueprint $table) {
            $table->string('locale')->default('en')->after('updated_at');

            // NULL for drafts, so only published resumes compete for the unique slot.
            $table->string('published_locale')->nullable()->virtualAs('case when published = 1 then locale end');
            $table->unique(['published_locale', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resumes', function (Blueprint $table) {
            $table->dropUnique(['published_locale', 'user_id']);
            $table->dropColumn(['published_locale', 'locale']);
        });
    }
};
