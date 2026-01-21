<?php

namespace App\Observers;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;

class ActivityObserver
{
    public function created(Model $model): void
    {
        Activity::create([
            'user_id'      => auth()->id(),
            'action'       => 'created',
            'subject_type' => get_class($model),
            'subject_id'   => $model->getKey(),
            'before'       => null,
            'after'        => $model->getAttributes(),
            'can_restore'  => true,
        ]);
    }

    public function updating(Model $model): void
    {
        $dirty = $model->getDirty();
        if (empty($dirty)) return;

        $original = $model->getOriginal();

        // password: не светим хэш
        if (array_key_exists('password', $dirty)) {
            Activity::create([
                'user_id'      => auth()->id(),
                'action'       => 'updated',
                'subject_type' => get_class($model),
                'subject_id'   => $model->getKey(),
                'before'       => [
                    'password' => ['before' => '—', 'after' => null],
                ],
                'after'        => [
                    'password' => ['before' => null, 'after' => 'changed'],
                ],
                'can_restore'  => true,
            ]);
            return;
        }

        $changes = [];
        foreach ($dirty as $field => $newValue) {
            $changes[$field] = [
                'before' => $original[$field] ?? null,
                'after'  => $newValue,
            ];
        }

        Activity::create([
            'user_id'      => auth()->id(),
            'action'       => 'updated',
            'subject_type' => get_class($model),
            'subject_id'   => $model->getKey(),
            'before'       => $changes,
            'after'        => $changes,
            'can_restore'  => true,
        ]);
    }

    public function deleted(Model $model): void
    {
        Activity::create([
            'user_id'      => auth()->id(),
            'action'       => 'deleted',
            'subject_type' => get_class($model),
            'subject_id'   => $model->getKey(),
            'before'       => $model->getAttributes(),
            'after'        => null,
            'can_restore'  => true,
        ]);
    }
}
