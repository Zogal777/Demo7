<?php

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequests\StoreServiceRequest;
use App\Http\Requests\ServiceRequests\UpdateServiceRequest;
use App\Models\Service;
use App\Models\ServiceGroup;

class ServiceController extends Controller
{
    public function index()
    {
        return inertia('Services', [
            'services' => Service::with('group')->latest()->get(),
        ]);
    }

    public function create()
    {
        return inertia('Services/CreateService', [
            'groups' => ServiceGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreServiceRequest $request)
    {
        $data = $request->validated();

        // Create new group if provided
        if (!empty($data['new_group_name'])) {
            $group = ServiceGroup::firstOrCreate([
                'name' => trim($data['new_group_name']),
            ]);
            $data['service_group_id'] = $group->id;
        }

        // Calculate final price per piece if kg pricing is used
        if (($data['pricing_type'] ?? 'piece') === 'kg') {
            $pricePerKg = (float) ($data['price_per_kg'] ?? 0);
            $weightG = (int) ($data['weight_g'] ?? 0);
            $data['price'] = round($pricePerKg * ($weightG / 1000), 2);
        }

        unset($data['new_group_name']);

        Service::create($data);

        return redirect()->route('services.index');
    }

    public function edit(Service $service)
    {
        return inertia('Services/EditService', [
            'service' => $service->load('group'),
            'groups' => ServiceGroup::orderBy('name')->get(['id','name']),
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service)
    {
        $data = $request->validated();

        if (!empty($data['new_group_name'])) {
            $group = ServiceGroup::firstOrCreate([
                'name' => trim($data['new_group_name']),
            ]);
            $data['service_group_id'] = $group->id;
        }

        if (($data['pricing_type'] ?? 'piece') === 'kg') {
            $pricePerKg = (float) ($data['price_per_kg'] ?? 0);
            $weightG = (int) ($data['weight_g'] ?? 0);
            $data['price'] = round($pricePerKg * ($weightG / 1000), 2);
        }

        unset($data['new_group_name']);

        $service->update($data);

        return redirect()->route('services.index');
    }

    public function destroy(Service $service)
    {
        $service->delete();
        return redirect()->route('services.index');
    }
}
