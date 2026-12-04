<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Automation\Models\Task;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\Pipeline;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord de l'agence : indicateurs clés filtrés par les
 * permissions de l'utilisateur.
 */
class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $stats = [];

        if ($user->can('clients.view')) {
            $stats['clients'] = Client::query()->where('status', 'active')->count();
        }

        if ($user->can('leads.view')) {
            $stats['leads_open'] = Lead::query()
                ->whereNotIn('status', [Lead::STATUS_CONVERTED, Lead::STATUS_LOST])
                ->count();
        }

        if ($user->can('events.view')) {
            $stats['events_upcoming'] = Event::query()
                ->whereNotIn('status', [EventStatus::Annule, EventStatus::Cloture, EventStatus::Facturation])
                ->whereBetween('starts_at', [now(), now()->addDays(30)])
                ->count();
        }

        if ($user->can('finance.view')) {
            $invoiced = '0.000';
            Invoice::query()
                ->whereNotIn('status', [InvoiceStatus::Draft, InvoiceStatus::Cancelled])
                ->whereYear('issue_date', now()->year)
                ->get(['subtotal', 'discount_amount', 'exchange_rate'])
                ->each(function (Invoice $invoice) use (&$invoiced): void {
                    $ht = bcsub($invoice->subtotal, $invoice->discount_amount, 3);
                    $invoiced = bcadd($invoiced, bcmul($ht, $invoice->exchange_rate, 3), 3);
                });
            $stats['invoiced_year'] = $invoiced;
        }

        $upcomingEvents = $user->can('events.view')
            ? Event::query()
                ->with('client:id,name')
                ->whereNotIn('status', [EventStatus::Annule])
                ->whereBetween('starts_at', [now(), now()->addDays(30)])
                ->orderBy('starts_at')
                ->limit(6)
                ->get()
                ->map(fn (Event $event) => [
                    'id' => $event->id,
                    'reference' => $event->reference,
                    'title' => $event->title,
                    'client' => $event->client?->name,
                    'starts_at' => $event->starts_at?->format('d/m/Y H:i'),
                    'city' => $event->city,
                    'status_label' => $event->status->label(),
                ])
            : collect();

        $myTasks = Task::query()
            ->where('status', Task::STATUS_TODO)
            ->where(fn ($q) => $q->where('assignee_id', $user->id)->orWhereNull('assignee_id'))
            ->orderByRaw('due_date is null, due_date')
            ->limit(8)
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'due_date' => $task->due_date?->format('d/m/Y'),
                'overdue' => $task->due_date !== null && $task->due_date->isPast(),
            ]);

        $pipeline = null;
        if ($user->can('opportunities.view')) {
            $default = Pipeline::default();
            if ($default !== null) {
                $counts = Opportunity::query()
                    ->selectRaw('stage_id, count(*) as total')
                    ->groupBy('stage_id')
                    ->pluck('total', 'stage_id');

                $pipeline = $default->stages()->get()->map(fn ($stage) => [
                    'name' => $stage->name,
                    'count' => (int) ($counts[$stage->id] ?? 0),
                ]);
            }
        }

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'upcomingEvents' => $upcomingEvents,
            'myTasks' => $myTasks,
            'pipeline' => $pipeline,
        ]);
    }
}
