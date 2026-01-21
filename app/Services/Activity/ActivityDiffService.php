<?php

namespace App\Services\Activity;

class ActivityDiffService
{
    public function build(string $entity, ?array $before, ?array $after): array
    {
        $fields = [];
        $itemsDiff = null;
        $contactsDiff = null;
        $total = null;

        /**
         * =======================
         * INVOICE
         * =======================
         */
        if ($entity === 'Invoice') {

            // ---------- INVOICE FIELDS ----------
            $invoiceFields = $before['invoice_fields'] ?? [];

            foreach ($invoiceFields as $field => $change) {
                $fields[$field] = [
                    'before'  => $change['before'] ?? null,
                    'after'   => $change['after'] ?? null,
                    'changed' => (($change['before'] ?? null) != ($change['after'] ?? null)),
                ];
            }

            // ---------- ITEMS ----------
            $beforeItems = $before['items'] ?? [];
            $afterItems  = $after['items'] ?? [];

            $itemsDiff = $this->diffListByIndex($beforeItems, $afterItems);

            // ---------- TOTAL (ALWAYS) ----------
            // ✅ если totals в activity не записались / null — считаем из items
            $beforeTotals = $this->resolveTotals($before, $beforeItems);
            $afterTotals  = $this->resolveTotals($after, $afterItems);

            $total = [
                'before' => $beforeTotals,
                'after'  => $afterTotals,
            ];

            return [
                'fields'   => $fields,
                'items'    => $itemsDiff,
                'contacts' => null,
                'total'    => $total,
            ];
        }

        /**
         * =======================
         * CLIENT
         * =======================
         */
        if ($entity === 'Client') {
            $clientFields = $before['client_fields'] ?? [];

            foreach ($clientFields as $field => $change) {
                $fields[$field] = [
                    'before'  => $change['before'] ?? null,
                    'after'   => $change['after'] ?? null,
                    'changed' => (($change['before'] ?? null) != ($change['after'] ?? null)),
                ];
            }

            $beforeContacts = $before['contacts'] ?? [];
            $afterContacts  = $after['contacts'] ?? [];

            $contactsDiff = $this->diffListByIndex($beforeContacts, $afterContacts);

            return [
                'fields'   => $fields,
                'items'    => null,
                'contacts' => $contactsDiff,
                'total'    => null,
            ];
        }

        /**
         * =======================
         * DEFAULT (User / Service)
         * =======================
         */
        foreach (($before ?? []) as $field => $change) {
            if (is_array($change) && array_key_exists('before', $change)) {
                $fields[$field] = [
                    'before'  => $change['before'],
                    'after'   => $change['after'],
                    'changed' => ($change['before'] != $change['after']),
                ];
            }
        }

        return [
            'fields'   => $fields,
            'items'    => null,
            'contacts' => null,
            'total'    => null,
        ];
    }

    // ======================= HELPERS =======================

    public function diffListByIndex(array $before, array $after): array
    {
        $added = [];
        $removed = [];
        $updated = [];

        $max = max(count($before), count($after));

        for ($i = 0; $i < $max; $i++) {
            $b = $before[$i] ?? null;
            $a = $after[$i] ?? null;

            if ($b === null && $a !== null) {
                $added[] = $a;
                continue;
            }

            if ($b !== null && $a === null) {
                $removed[] = $b;
                continue;
            }

            if ($b !== null && $a !== null) {
                if ($this->normalize($b) != $this->normalize($a)) {
                    $updated[] = [
                        'before' => $b,
                        'after'  => $a,
                    ];
                }
            }
        }

        return [
            'added'   => $added,
            'updated' => $updated,
            'removed' => $removed,
        ];
    }

    private function normalize(array $row): array
    {
        unset($row['id'], $row['created_at'], $row['updated_at'], $row['deleted_at']);
        return $row;
    }

    /**
     * ✅ берём totals из activity, а если их нет/пустые — считаем из items
     */
    private function resolveTotals(?array $payload, array $items): array
    {
        $tw = $payload['total_without_pvn'] ?? null;
        $tp = $payload['total_pvn'] ?? null;
        $ts = $payload['total_sum'] ?? null;

        $hasAny = $tw !== null || $tp !== null || $ts !== null;

        if ($hasAny) {
            return [
                'total_without_pvn' => $tw,
                'total_pvn'         => $tp,
                'total_sum'         => $ts,
            ];
        }

        // fallback: calc from items
        $calc = $this->calcTotalsFromItems($items);

        return [
            'total_without_pvn' => $calc['total_without_pvn'],
            'total_pvn'         => $calc['total_pvn'],
            'total_sum'         => $calc['total_sum'],
        ];
    }

    private function calcTotalsFromItems(array $items): array
    {
        $totalWithout = 0.0;
        $totalPvn = 0.0;

        foreach ($items as $it) {
            $qty  = (float)($it['quantity'] ?? 0);
            $price = (float)($it['price'] ?? 0);
            $pvnRate = (float)($it['pvn'] ?? 0);

            $sum = $qty * $price;
            $pvn = $sum * ($pvnRate / 100);

            $totalWithout += $sum;
            $totalPvn += $pvn;
        }

        return [
            'total_without_pvn' => round($totalWithout, 2),
            'total_pvn'         => round($totalPvn, 2),
            'total_sum'         => round($totalWithout + $totalPvn, 2),
        ];
    }
}
