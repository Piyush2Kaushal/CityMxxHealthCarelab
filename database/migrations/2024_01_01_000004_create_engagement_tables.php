<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // --- Booking requests: every public form submission lands here ---
        Schema::create('booking_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();          // BR-2024-00001
            $table->string('name', 120);
            $table->string('mobile', 20);
            $table->string('email', 160)->nullable();
            $table->text('message')->nullable();
            $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests')->nullOnDelete();
            $table->string('preferred_date')->nullable();
            $table->enum('source', ['contact_page', 'popup', 'hero', 'floating', 'test_modal', 'other'])
                  ->default('contact_page');
            $table->enum('status', ['new', 'contacted', 'scheduled', 'completed', 'cancelled'])
                  ->default('new');
            $table->text('admin_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('source');
            $table->index('mobile');
        });

        // --- Newsletter subscribers ---
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->unique();
            $table->boolean('is_subscribed')->default(true);
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('is_subscribed');
        });

        // --- Navigation menus (header + footer quick links) ---
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->enum('location', ['header', 'footer'])->default('header');
            $table->string('label', 80);
            $table->string('url', 300);
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['location', 'is_active', 'sort_order']);
        });

        // --- Social links ---
        Schema::create('social_links', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 40);          // facebook|instagram|...
            $table->string('icon', 40);              // lucide icon name
            $table->string('url', 400);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        // --- Admin activity log (audit trail) ---
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);            // created|updated|deleted|login|logout|reordered
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 400);
            $table->json('properties')->nullable();  // before/after diff
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('social_links');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('booking_requests');
    }
};
