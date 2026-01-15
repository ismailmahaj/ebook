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
        Schema::table('ebooks', function (Blueprint $table) {
            $table->string('cover_image_url', 500)->nullable()->change();
            $table->string('pdf_file_path', 500)->nullable()->change();
            $table->unsignedBigInteger('pdf_file_size')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ebooks', function (Blueprint $table) {
            $table->string('cover_image_url', 500)->nullable(false)->change();
            $table->string('pdf_file_path', 500)->nullable(false)->change();
            $table->unsignedBigInteger('pdf_file_size')->nullable(false)->change();
        });
    }
};
