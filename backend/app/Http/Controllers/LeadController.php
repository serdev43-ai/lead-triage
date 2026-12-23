<?php

namespace App\Http\Controllers;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Urgency;
use App\Models\Lead;
use App\Services\LeadRouter;
use App\Services\LeadWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public function __construct(private LeadWorkflow $workflow) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'type' => ['nullable', Rule::enum(LeadType::class)],
            'urgency' => ['nullable', Rule::enum(Urgency::class)],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $leads = Lead::query();
        foreach (['status', 'type', 'urgency', 'source'] as $field) {
            $leads->when($filters[$field] ?? null, fn (Builder $q, $value) => $q->where($field, $value));
        }
        // Spam is hidden until somebody asks for it.
        if (empty($filters['status']) && ($filters['type'] ?? null) !== LeadType::Spam->value) {
            $leads->where('status', '!=', LeadStatus::Spam);
        }
        $leads->when($filters['q'] ?? null, function (Builder $q, string $text) {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $q->where(function (Builder $or) use ($like) {
                foreach (['sender_name', 'sender_email', 'subject', 'body', 'summary'] as $column) {
                    $or->orWhereRaw("lower({$column}) like lower(?) escape '\\'", [$like]);
                }
            });
        });

        $page = $leads->orderByDesc('received_at')->orderByDesc('id')->paginate(20, [
            'id', 'source', 'status', 'type', 'urgency', 'language', 'sender_name', 'sender_email',
            'subject', 'summary', 'body', 'taken_by', 'received_at', 'taken_at', 'snoozed_until',
        ]);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Lead $lead) => [
                ...$lead->only('id', 'source', 'status', 'type', 'urgency', 'language', 'sender_name', 'sender_email', 'taken_by', 'received_at', 'taken_at', 'snoozed_until'),
                'summary' => $lead->summary ?? mb_strimwidth($lead->body, 0, 160, '…'),
            ]),
            'total' => $page->total(),
            'pages' => $page->lastPage(),
        ]);
    }

    public function show(Lead $lead): JsonResponse
    {
        return response()->json($lead->load('events', 'messages'));
    }

    public function take(Request $request, Lead $lead): JsonResponse
    {
        return $this->result($lead, $this->workflow->take($lead, $request->user()->name));
    }

    public function snooze(Request $request, Lead $lead): JsonResponse
    {
        return $this->result($lead, $this->workflow->snooze($lead, $request->user()->name));
    }

    public function close(Request $request, Lead $lead): JsonResponse
    {
        return $this->result($lead, $this->workflow->close($lead, $request->user()->name));
    }

    public function classify(Request $request, Lead $lead, LeadRouter $router): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(LeadType::class)],
            'urgency' => ['required', Rule::enum(Urgency::class)],
        ]);

        $done = $this->workflow->reclassify($lead, $request->user()->name, LeadType::from($data['type']), Urgency::from($data['urgency']));
        // A lead rescued from spam or from manual review still has to get its confirmation.
        $done && $router->route($lead);

        return $this->result($lead, $done);
    }

    private function result(Lead $lead, bool $done): JsonResponse
    {
        abort_unless($done, 409, 'The lead has already been changed by someone else.');

        return $this->show($lead);
    }
}
