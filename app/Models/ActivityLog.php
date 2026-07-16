<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'tbl_activity_logs';

    protected $fillable = [
        'user_id', 'user_name', 'action', 'module',
        'description', 'model_type', 'model_id',
        'ip_address', 'user_agent', 'old_values', 'new_values',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    
    public static function log(
        string $action,
        string $module,
        string $description,
        $model = null,
        array $oldValues = [],
        array $newValues = []
    ) {
        static::create([
            'user_id'     => auth()->id(),
            'user_name'   => auth()->user()?->name ?? 'System',
            'action'      => $action,
            'module'      => $module,
            'description' => $description,
            'model_type'  => $model ? get_class($model) : null,
            'model_id'    => $model?->id,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
            'old_values'  => $oldValues ?: null,
            'new_values'  => $newValues ?: null,
        ]);
    }
}