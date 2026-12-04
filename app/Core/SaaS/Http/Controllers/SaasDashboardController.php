<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord plateforme (CDC §21) : activité commerciale (agences,
 * abonnements, revenu récurrent, impayés), consommation IA et
 * supervision technique. Uniquement des agrégats : aucune donnée métier.
 */
class SaasDashboardController
{
    public function __invoke(): Response
    {
        $current = TenantSubscription::query()
            ->whereIn('status', SubscriptionStatus::currentValues())
            ->get(['id', 'tenant_id', 'status', 'price']);

        // Revenu mensuel récurrent HT : abonnements payants hors essai.
        $mrr = '0.000';
        foreach ($current as $subscription) {
            if ($subscription->status !== SubscriptionStatus::Trialing) {
                $mrr = bcadd($mrr, $subscription->price, 3);
            }
        }

        $overdue = SaasInvoice::query()
            ->where('status', SaasInvoice::STATUS_ISSUED)
            ->whereDate('due_at', '<', today());

        return Inertia::render('saas/Dashboard', [
            'stats' => [
                'tenants' => Tenant::query()->count(),
                'activeTenants' => Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->count(),
                'users' => User::query()->count(),
                'trialing' => $current->where('status', SubscriptionStatus::Trialing)->count(),
                'paying' => $current->filter(fn (TenantSubscription $s): bool => $s->status !== SubscriptionStatus::Trialing && bccomp($s->price, '0', 3) > 0)->count(),
                'pastDue' => $current->where('status', SubscriptionStatus::PastDue)->count(),
                'mrr' => $mrr,
                'overdueCount' => (clone $overdue)->count(),
                'overdueTotal' => (string) ((clone $overdue)->sum('total') ?: '0'),
                'collectedThisMonth' => (string) (SaasInvoice::query()
                    ->where('status', SaasInvoice::STATUS_PAID)
                    ->where('paid_at', '>=', now()->startOfMonth()->toDateString())
                    ->sum('total') ?: '0'),
            ],
            'trialsEnding' => TenantSubscription::query()
                ->with(['tenant:id,name', 'plan:id,name'])
                ->where('status', SubscriptionStatus::Trialing)
                ->whereBetween('trial_ends_at', [now(), now()->addDays(7)])
                ->orderBy('trial_ends_at')
                ->get()
                ->map(fn (TenantSubscription $s): array => [
                    'tenant_id' => $s->tenant_id,
                    'tenant' => $s->tenant?->name,
                    'plan' => $s->plan?->name,
                    'ends' => $s->trial_ends_at?->format('d/m/Y'),
                ]),
            'aiUsage' => $this->aiUsage(),
            'health' => $this->health(),
        ]);
    }

    /**
     * Consommation IA sur 30 jours par agence (table du module AI, lue en
     * agrégat : le Core ne dépend pas des classes du module).
     *
     * @return list<array{tenant: string|null, requests: int, tokens: int}>
     */
    private function aiUsage(): array
    {
        $rows = DB::table('ai_interactions')
            ->join('tenants', 'tenants.id', '=', 'ai_interactions.tenant_id')
            ->where('ai_interactions.created_at', '>=', now()->subDays(30))
            ->groupBy('tenants.id', 'tenants.name')
            ->orderByDesc('requests')
            ->limit(8)
            ->get([
                'tenants.name as tenant',
                DB::raw('COUNT(*) as requests'),
                DB::raw('COALESCE(SUM(ai_interactions.input_tokens), 0) + COALESCE(SUM(ai_interactions.output_tokens), 0) as tokens'),
            ])
            ->map(fn (object $row): array => [
                'tenant' => is_string($row->tenant) ? $row->tenant : null,
                'requests' => (int) $row->requests,
                'tokens' => (int) $row->tokens,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * Supervision technique : planificateur, files, intégrations.
     *
     * @return list<array{label: string, status: string, detail: string}>
     */
    private function health(): array
    {
        $heartbeat = Cache::get('saas:scheduler_heartbeat');
        $lastRun = is_string($heartbeat) ? Carbon::parse($heartbeat) : null;
        $schedulerOk = $lastRun !== null && $lastRun->gt(now()->subMinutes(5));

        $pendingJobs = DB::table('jobs')->count();
        $failedJobs = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();
        $failedAutomations = DB::table('automation_runs')->where('status', 'failed')->where('updated_at', '>=', now()->subDay())->count();

        $mailer = (string) config('mail.default');

        return [
            [
                'label' => 'Planificateur (cron)',
                'status' => $schedulerOk ? 'ok' : 'error',
                'detail' => $lastRun === null
                    ? 'Jamais exécuté : ajoutez « * * * * * php artisan schedule:run » au cron du serveur.'
                    : 'Dernière exécution : '.$lastRun->format('d/m/Y H:i'),
            ],
            [
                'label' => 'File de traitement',
                'status' => $failedJobs > 0 ? 'warning' : 'ok',
                'detail' => "{$pendingJobs} tâche(s) en attente · {$failedJobs} échec(s) sur 24 h",
            ],
            [
                'label' => 'Automatisations',
                'status' => $failedAutomations > 0 ? 'warning' : 'ok',
                'detail' => "{$failedAutomations} exécution(s) en échec sur 24 h",
            ],
            [
                'label' => 'Envoi d\'emails',
                'status' => in_array($mailer, ['log', 'array'], true) ? 'error' : 'ok',
                'detail' => in_array($mailer, ['log', 'array'], true)
                    ? "Pilote « {$mailer} » : aucun email ne part réellement (configurer SMTP)."
                    : "Pilote « {$mailer} »",
            ],
            [
                'label' => 'Assistant IA (Anthropic)',
                'status' => filled(config('services.anthropic.key')) ? 'ok' : 'warning',
                'detail' => filled(config('services.anthropic.key')) ? 'Clé API configurée' : 'ANTHROPIC_API_KEY absente',
            ],
            [
                'label' => 'Notifications push (VAPID)',
                'status' => filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key')) ? 'ok' : 'warning',
                'detail' => filled(config('webpush.vapid.public_key')) ? 'Clés configurées' : 'Non configurées (php artisan webpush:vapid)',
            ],
            [
                'label' => 'WhatsApp Business / réseaux sociaux',
                'status' => 'warning',
                'detail' => 'Non branchés (phase 5b, identifiants Meta requis)',
            ],
        ];
    }
}
