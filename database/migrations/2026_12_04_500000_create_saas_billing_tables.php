<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Phase 8 — Commercialisation SaaS : plans commerciaux (modules, quotas,
 * essai), cycle de vie des abonnements et facturation de la plateforme.
 * Données PLATEFORME : pas de scope tenant automatique (les factures SaaS
 * restent lisibles par leur agence via des requêtes explicites).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->string('description')->nullable()->after('slug');
            // Modules optionnels inclus (finance, marketing, automation, ai).
            $table->json('features')->nullable()->after('limits');
            $table->unsignedSmallInteger('trial_days')->default(0)->after('features');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('trial_days');
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table): void {
            // Prix figé à la souscription (une hausse de tarif ne s'applique
            // pas rétroactivement).
            $table->decimal('price', 12, 3)->default(0)->after('status');
            $table->string('currency', 3)->default('TND')->after('price');
            $table->timestamp('trial_ends_at')->nullable()->after('ends_at');
            $table->timestamp('current_period_start')->nullable()->after('trial_ends_at');
            $table->timestamp('current_period_end')->nullable()->after('current_period_start');
            $table->boolean('cancel_at_period_end')->default(false)->after('current_period_end');
            $table->timestamp('cancelled_at')->nullable()->after('cancel_at_period_end');
        });

        Schema::create('saas_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('tenant_subscriptions')->nullOnDelete();
            $table->string('number')->unique();
            $table->string('plan_name');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('amount', 12, 3);       // HT
            $table->decimal('tax_rate', 5, 2);
            $table->decimal('tax_amount', 12, 3);
            $table->decimal('stamp_duty', 12, 3)->default(0);
            $table->decimal('total', 12, 3);        // TTC
            $table->string('currency', 3)->default('TND');
            $table->string('status')->default('issued')->index(); // issued|paid|void
            $table->date('issued_at');
            $table->date('due_at');
            $table->date('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->unique(['subscription_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_invoices');

        Schema::table('tenant_subscriptions', function (Blueprint $table): void {
            $table->dropColumn([
                'price', 'currency', 'trial_ends_at', 'current_period_start',
                'current_period_end', 'cancel_at_period_end', 'cancelled_at',
            ]);
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn(['description', 'features', 'trial_days', 'sort_order']);
        });
    }
};
