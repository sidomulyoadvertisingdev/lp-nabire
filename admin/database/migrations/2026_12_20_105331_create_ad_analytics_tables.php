<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->uuid('reference')->unique();
            foreach (['source', 'medium', 'campaign', 'content'] as $dimension) {
                $table->string('utm_'.$dimension, 100)->default('');
            }
            $table->string('product', 150)->default('');
            $table->string('position', 16)->default('');
            $table->dateTime('clicked_at')->nullable();
            $table->dateTime('visited_at')->index();
        });

        Schema::create('ad_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ad_visit_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 24);
            $table->unsignedBigInteger('amount')->nullable();
            $table->date('received_on')->index();
        });

        Schema::create('ad_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->date('spent_on')->index();
            $table->string('utm_source', 100)->default('');
            $table->string('utm_campaign', 100)->default('');
            $table->unsignedBigInteger('amount');
            $table->unique(['campaign_id', 'spent_on', 'utm_source', 'utm_campaign']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_costs');
        Schema::dropIfExists('ad_leads');
        Schema::dropIfExists('ad_visits');
    }
};
