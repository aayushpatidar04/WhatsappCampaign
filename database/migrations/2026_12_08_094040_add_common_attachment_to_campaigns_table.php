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
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('common_attachment_path')->nullable()->after('country_code');
            $table->string('common_attachment_filename')->nullable()->after('common_attachment_path');
            $table->string('common_attachment_mime_type')->nullable()->after('common_attachment_filename');
            $table->unsignedBigInteger('common_attachment_size_bytes')->nullable()->after('common_attachment_mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'common_attachment_path',
                'common_attachment_filename',
                'common_attachment_mime_type',
                'common_attachment_size_bytes',
            ]);
        });
    }
};
