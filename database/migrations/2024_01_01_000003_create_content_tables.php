<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Test categories (Stool Test, Blood Test, ...) ---
        Schema::create('test_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        // --- Lab tests ---
        Schema::create('lab_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_category_id')->constrained('test_categories')->cascadeOnDelete();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('price', 40)->default('Ask for price');   // "₹200" | "Ask for price"
            $table->string('price_suffix', 60)->nullable();          // "onwards / test"
            $table->decimal('price_value', 10, 2)->nullable();       // numeric mirror, for sorting/filtering
            $table->text('description');
            $table->string('sample_type', 120);
            $table->string('purpose', 200);
            $table->string('image_url')->nullable();                 // fallback / external URL
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['test_category_id', 'is_active', 'sort_order']);
            $table->index(['is_popular', 'is_active']);
            $table->fullText(['title', 'description', 'purpose']);
        });

        // --- Reusable page sections (Hero, About, Specialties heading, WhyChoose heading...) ---
        // Every editable heading / paragraph / label on the public site.
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40);              // home|about|service|contact|global
            $table->string('key', 80);               // hero|about|specialties|why_choose|working_hours|...
            $table->string('label')->nullable();     // admin-facing name
            $table->string('eyebrow')->nullable();   // <SectionLabel> text
            $table->string('heading')->nullable();
            $table->string('subheading')->nullable();
            $table->text('body')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('image_url')->nullable();
            $table->json('extra')->nullable();       // free-form per-section payload
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['page', 'key']);
            $table->index(['page', 'is_active']);
        });

        // --- Section list items (About bullets, Mission bullets, WhyChoose points, Facilities...) ---
        Schema::create('section_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('icon', 60)->nullable();          // lucide icon name
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['section_id', 'is_active', 'sort_order']);
        });

        // --- Specialties cards (Advanced Pathology Lab, Home Sample Collection...) ---
        Schema::create('specialties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        // --- Gallery (masonry lab images + lightbox) ---
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('image_url')->nullable();
            $table->string('alt_text');
            $table->string('caption')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        // --- Partners / brand collaborators (used on Home + About) ---
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('name', 160);
            $table->string('short_name', 80)->nullable();    // "Max Lab" for the Brands strip
            $table->string('logo_url')->nullable();
            $table->json('points')->nullable();              // bullet list on the About page
            $table->decimal('reference_price', 10, 2)->nullable(); // Search Test modal price
            $table->boolean('show_on_home')->default(true);
            $table->boolean('show_on_about')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        // --- Working hours ---
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->string('day', 20);                       // Monday..Sunday
            $table->unsignedTinyInteger('day_index');        // 0 = Monday, for stable ordering
            $table->string('hours', 60);                     // "7:00 AM – 7:30 PM"
            $table->boolean('is_closed')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('day_index');
        });

        // --- FAQs ---
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40)->default('about');    // where it renders
            $table->string('question', 400);
            $table->text('answer');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['page', 'is_active', 'sort_order']);
        });

        // --- Coupons ---
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 160);
            $table->string('description', 400);
            $table->string('badge', 40);                     // "20% OFF"
            $table->enum('discount_type', ['percent', 'fixed'])->default('percent');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_till')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'valid_till']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('working_hours');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('specialties');
        Schema::dropIfExists('section_items');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('lab_tests');
        Schema::dropIfExists('test_categories');
    }
};
