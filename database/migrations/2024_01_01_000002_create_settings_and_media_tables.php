<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Global key/value site settings — contact info, socials, SEO, feature flags.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60)->default('general');   // general|contact|social|seo|popup|maps
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->enum('type', ['string', 'text', 'boolean', 'integer', 'json', 'image', 'url'])
                  ->default('string');
            $table->string('label')->nullable();
            $table->string('hint')->nullable();
            $table->boolean('is_public')->default(true);       // exposed to the public API
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['group', 'is_public']);
        });

        // Centralised media library — every uploaded image lives here.
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 30)->default('public');
            $table->string('path');                            // media/2024/06/uuid.webp
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->string('extension', 12);
            $table->unsignedBigInteger('size');                // bytes
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('collection', 60)->default('general');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('collection');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
        Schema::dropIfExists('settings');
    }
};
