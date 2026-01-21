<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequests\StoreClientRequest;
use App\Http\Requests\ClientRequests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Activity;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function index()
    {
        return Inertia::render('Clients', [
            'clients' => Client::with('contacts')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Clients/Create');
    }

    public function store(StoreClientRequest $request)
    {
        $client = Client::create($request->validated());

        foreach ($request->contacts ?? [] as $contact) {
            $client->contacts()->create($contact);
        }

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client created successfully');
    }

    public function edit(Client $client)
    {
        return Inertia::render('Clients/Edit', [
            'client' => $client->load('contacts'),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $validated = $request->validated();

        // snapshot BEFORE
        $beforeClient = $client->getOriginal();

        // ✅ берём только нужные поля, чтобы diff был стабильный
        $beforeContacts = $client->contacts()
            ->get()
            ->map(fn ($c) => $c->only(['type', 'value', 'comment']))
            ->values()
            ->toArray();

        // ✅ обновляем без observer'а, чтобы не было дубля
        $client->withoutEvents(function () use ($client, $validated, $request) {
            $client->update($validated);

            $client->contacts()->delete();

            foreach ($request->contacts ?? [] as $contact) {
                $client->contacts()->create([
                    'type'    => $contact['type'] ?? '',
                    'value'   => $contact['value'] ?? '',
                    'comment' => $contact['comment'] ?? '',
                ]);
            }
        });

        // snapshot AFTER
        $client->refresh();
        $afterClient = $client->getAttributes();

        $afterContacts = $client->contacts()
            ->get()
            ->map(fn ($c) => $c->only(['type', 'value', 'comment']))
            ->values()
            ->toArray();

        // вычисляем изменённые поля клиента
        $changedClientFields = [];
        foreach ($validated as $k => $v) {
            $old = $beforeClient[$k] ?? null;
            if ($old != $v) {
                $changedClientFields[$k] = ['before' => $old, 'after' => $v];
            }
        }

        // ✅ пишем одну активность с contacts
        Activity::create([
            'user_id'      => auth()->id(),
            'action'       => 'updated',
            'subject_type' => get_class($client),
            'subject_id'   => $client->getKey(),
            'before'       => [
                'client_fields' => $changedClientFields,
                'contacts'      => $beforeContacts,
            ],
            'after'        => [
                'client_fields' => $changedClientFields,
                'contacts'      => $afterContacts,
            ],
            'can_restore'  => true,
        ]);

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client updated successfully');
    }

    public function destroy(Client $client)
    {
        $client->contacts()->delete();
        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client deleted successfully');
    }

    public function search(Request $request)
    {
        return Client::where('business_name', 'like', "%{$request->q}%")
            ->select('id', 'business_name', 'address', 'bank_account')
            ->orderByDesc('created_at')
            ->get();
    }
}
