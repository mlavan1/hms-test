<?php

namespace App\Support;

/**
 * Shared HTML fragments for DataTables columns.
 * Keeps presentation out of controllers and consistent across modules.
 */
class DataTableFormat
{
    public static function patientInfo($patient): string
    {
        return '<div><strong>' . e($patient->name ?? 'N/A') . '</strong><br><small class="text-muted">'
            . e($patient->mrn ?? 'N/A') . '</small></div>';
    }

    public static function badge(?string $value, array $colorMap, string $fallback = 'secondary'): string
    {
        $value = (string) $value;

        return '<span class="badge bg-label-' . ($colorMap[$value] ?? $fallback) . '">' . e(ucfirst($value)) . '</span>';
    }

    public static function money($amount): string
    {
        return config('hospital.currency', 'LKR') . ' ' . number_format((float) $amount, 2);
    }

    /**
     * Reusable DataTables filter for the encrypted patient relation:
     * partial match on MRN + exact blind-index match on name.
     */
    public static function patientFilter($query, string $keyword): void
    {
        $query->whereHas('patient', function ($p) use ($keyword) {
            $p->where('mrn', 'like', "%{$keyword}%")
              ->when(\App\Models\Patient::hashFor($keyword), fn($p2, $hash) => $p2->orWhere('name_hash', $hash));
        });
    }
}
