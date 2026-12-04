<?php

declare(strict_types=1);

namespace App\Modules\Automation\Jobs;

use App\Core\Shared\Jobs\TenantAwareJob;
use App\Models\User;
use App\Modules\Automation\Mail\AutomationEmail;
use App\Modules\Automation\Models\AutomationRun;
use App\Modules\Automation\Models\Task;
use App\Modules\Automation\Notifications\AutomationNotification;
use App\Modules\Automation\Services\AutomationService;
use App\Modules\Automation\Services\SubjectContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

/**
 * Exécute l'action d'une règle pour un run donné (CDC §13 : exécution
 * en arrière-plan, gestion des erreurs, reprises via automation:scan).
 */
class RunAutomationJob extends TenantAwareJob
{
    public function __construct(public readonly int $runId)
    {
        parent::__construct();
    }

    protected function handleForTenant(): void
    {
        $run = AutomationRun::query()->with('rule')->find($this->runId);

        if ($run === null || $run->status === AutomationRun::STATUS_SUCCESS) {
            return;
        }

        $run->increment('attempts');

        /** @var class-string<Model> $subjectClass */
        $subjectClass = $run->subject_type;
        $subject = $subjectClass::query()->find($run->subject_id);

        if ($subject === null || $run->rule === null) {
            $run->update(['status' => AutomationRun::STATUS_SKIPPED, 'output' => 'Sujet ou règle introuvable.']);

            return;
        }

        try {
            $output = AutomationService::withoutTriggers(
                fn (): string => $this->executeAction($run->rule->action, $subject),
            );

            $run->update(['status' => AutomationRun::STATUS_SUCCESS, 'output' => $output, 'error' => null]);
        } catch (\Throwable $e) {
            $run->update([
                'status' => AutomationRun::STATUS_FAILED,
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);
        }
    }

    /**
     * @param  array{type: string, params: array<string, mixed>}  $action
     */
    private function executeAction(array $action, Model $subject): string
    {
        $context = app(SubjectContext::class)->describe($subject);
        $params = $action['params'];

        return match ($action['type']) {
            'email' => $this->sendEmail($params, $context),
            'task' => $this->createTask($params, $context, $subject),
            'notify' => $this->notifyOwner($params, $context),
            default => throw new \InvalidArgumentException("Action inconnue : {$action['type']}"),
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{label: string, reference: string|null, client_email: string|null, client_name: string|null, owner_id: int|null, url: string|null}  $context
     */
    private function sendEmail(array $params, array $context): string
    {
        $interpolate = app(SubjectContext::class);

        $to = match ($params['to'] ?? 'client') {
            'client' => $context['client_email'],
            'owner' => $context['owner_id'] !== null
                ? User::query()->find($context['owner_id'])?->email
                : null,
            'custom' => $params['custom_email'] ?? null,
            default => null,
        };

        if ($to === null || $to === '') {
            return 'Aucun destinataire disponible : email ignoré.';
        }

        $subjectLine = $interpolate->interpolate((string) ($params['subject'] ?? ''), $context);
        $body = $interpolate->interpolate((string) ($params['body'] ?? ''), $context);

        Mail::to($to)->send(new AutomationEmail($subjectLine, $body));

        return "Email envoyé à {$to}.";
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{label: string, reference: string|null, client_email: string|null, client_name: string|null, owner_id: int|null, url: string|null}  $context
     */
    private function createTask(array $params, array $context, Model $subject): string
    {
        $title = app(SubjectContext::class)->interpolate((string) ($params['title'] ?? 'Tâche'), $context);

        Task::query()->create([
            'title' => $title,
            'assignee_id' => $context['owner_id'],
            'related_type' => $subject->getMorphClass(),
            'related_id' => $subject->getKey(),
            'due_date' => isset($params['due_in_days'])
                ? now()->addDays((int) $params['due_in_days'])->toDateString()
                : null,
        ]);

        return "Tâche créée : {$title}";
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{label: string, reference: string|null, client_email: string|null, client_name: string|null, owner_id: int|null, url: string|null}  $context
     */
    private function notifyOwner(array $params, array $context): string
    {
        if ($context['owner_id'] === null) {
            return 'Aucun responsable : notification ignorée.';
        }

        $user = User::query()->find($context['owner_id']);

        if ($user === null) {
            return 'Responsable introuvable : notification ignorée.';
        }

        $message = app(SubjectContext::class)
            ->interpolate((string) ($params['message'] ?? $context['label']), $context);

        $user->notify(new AutomationNotification($message, $context['url']));

        return "Notification envoyée à {$user->email}.";
    }
}
