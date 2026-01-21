<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Services\Activity\ActivityLabelService;
use App\Services\Activity\ActivityDiffService;

class ActivityController extends Controller
{
    public function index()
    {
        $activities = Activity::with('user')
            ->latest()
            ->limit(500)
            ->get()
            ->map(function ($a) {
                $entity = class_basename($a->subject_type);

                return [
                    'id'          => $a->id,
                    'user_name'   => $a->user?->name ?? 'System',
                    'action'      => $a->action,
                    'entity'      => $entity,
                    'entity_id'   => $a->subject_id,
                    'created_at'  => $a->created_at->format('Y-m-d H:i:s'),
                    'can_restore' => $a->can_restore,
                    'has_changes' => $a->action === 'updated'
                        && is_array($a->before)
                        && count($a->before) > 0,
                ];
            });

        return Inertia::render('Activities', [
            'activities' => $activities,
        ]);
    }

    public function restore(Activity $activity): RedirectResponse
    {
        abort_unless($activity->can_restore, 403);

        $modelClass = $activity->subject_type;
        $entity     = class_basename($modelClass);

        match ($activity->action) {
            'updated' => $this->restoreUpdated($activity, $modelClass, $entity),
            'created' => $this->restoreCreated($activity, $modelClass),
            'deleted' => $this->restoreDeleted($activity, $modelClass),
            default   => abort(400, 'Unsupported activity type'),
        };

        $activity->update(['can_restore' => false]);

        return back();
    }

    protected function restoreUpdated(Activity $activity, string $modelClass, string $entity): void
    {
        if (!is_array($activity->before)) {
            return;
        }

        // ===== INVOICE =====
        if ($entity === 'Invoice') {
            DB::transaction(function () use ($activity, $modelClass) {
                $invoice = $modelClass::with('items')->findOrFail($activity->subject_id);

                $invoiceFields = $activity->before['invoice_fields'] ?? [];
                foreach ($invoiceFields as $field => $change) {
                    if (in_array($field, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                        continue;
                    }
                    $invoice->$field = $change['before'] ?? null;
                }

                $beforeItems = $activity->before['items'] ?? [];

                $invoice->timestamps = false;
                $invoice->save();

                $invoice->items()->delete();

                $totalWithout = 0;
                $totalPvn = 0;

                foreach ($beforeItems as $it) {
                    $qty  = (float)($it['quantity'] ?? 0);
                    $price = (float)($it['price'] ?? 0);
                    $pvnRate = (float)($it['pvn'] ?? 0);

                    $sum = $qty * $price;
                    $pvn = $sum * ($pvnRate / 100);

                    $invoice->items()->create([
                        'item'        => $it['item'] ?? '',
                        'description' => $it['description'] ?? '',
                        'quantity'    => $qty,
                        'price'       => $price,
                        'pvn'         => $pvnRate,
                        'item_sum'    => $sum,
                    ]);

                    $totalWithout += $sum;
                    $totalPvn += $pvn;
                }

                $invoice->update([
                    'total_without_pvn' => $totalWithout,
                    'total_pvn'         => $totalPvn,
                    'total_sum'         => $totalWithout + $totalPvn,
                ]);

                $invoice->timestamps = true;
            });

            return;
        }

        // ===== CLIENT =====
        if ($entity === 'Client') {
            DB::transaction(function () use ($activity, $modelClass) {
                $client = $modelClass::with('contacts')->findOrFail($activity->subject_id);

                $clientFields = $activity->before['client_fields'] ?? [];
                foreach ($clientFields as $field => $change) {
                    if (in_array($field, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                        continue;
                    }
                    $client->$field = $change['before'] ?? null;
                }

                $beforeContacts = $activity->before['contacts'] ?? [];

                $client->timestamps = false;
                $client->save();

                $client->contacts()->delete();
                foreach ($beforeContacts as $c) {
                    $client->contacts()->create([
                        'type'    => $c['type'] ?? '',
                        'value'   => $c['value'] ?? '',
                        'comment' => $c['comment'] ?? '',
                    ]);
                }

                $client->timestamps = true;
            });

            return;
        }

        // ===== DEFAULT =====
        $model = $modelClass::findOrFail($activity->subject_id);

        foreach ($activity->before as $field => $change) {
            if (!is_array($change) || !array_key_exists('before', $change)) {
                continue;
            }

            if (in_array($field, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                continue;
            }

            $model->$field = $change['before'];
        }

        $model->timestamps = false;
        $model->save();
        $model->timestamps = true;
    }

    protected function restoreCreated(Activity $activity, string $modelClass): void
    {
        $modelClass::whereKey($activity->subject_id)->delete();
    }

    protected function restoreDeleted(Activity $activity, string $modelClass): void
    {
        if (!is_array($activity->before)) {
            abort(400, 'Cannot restore deleted record.');
        }

        if ($modelClass::whereKey($activity->subject_id)->exists()) {
            return;
        }

        $data = $activity->before;
        unset($data['created_at'], $data['updated_at'], $data['deleted_at']);

        $modelClass::create($data);
    }

    // ================= CHANGES =================
    public function changes(Activity $activity, ActivityDiffService $diff)
    {
        abort_unless($activity->action === 'updated', 404);

        $entity = class_basename($activity->subject_type);

        $payload = $diff->build($entity, $activity->before, $activity->after);

        $labels = [];
        foreach ($payload['fields'] as $field => $_) {
            $labels[$field] = ActivityLabelService::field($entity, $field);
        }

        return Inertia::render('Activities/Changes', [
            'activity' => [
                'id'         => $activity->id,
                'user_name'  => $activity->user?->name ?? 'System',
                'entity'     => $entity,
                'entity_id'  => $activity->subject_id,
                'created_at' => $activity->created_at->format('Y-m-d H:i:s'),

                'fields'     => $payload['fields'],
                'items'      => $payload['items'],
                'contacts'   => $payload['contacts'],
                'total'      => $payload['total'],  // ✅ total живёт тут
                'labels'     => $labels,
            ],
        ]);
    }
}
