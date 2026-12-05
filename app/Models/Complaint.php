<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const CATEGORIES = ['roads', 'streetlights', 'drainage', 'waste', 'facilities', 'other'];

    protected $fillable = ['reference', 'submission_id', 'category', 'location', 'description', 'status'];

    protected function casts(): array
    {
        return ['status' => ComplaintStatus::class];
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ComplaintUpdate::class)->orderBy('id');
    }

    public function trackingSummary(): array
    {
        return [
            'reference' => $this->reference,
            'category' => $this->category,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updates' => $this->updates->map(fn (ComplaintUpdate $update) => [
                'status' => $update->status,
                'created_at' => $update->created_at,
            ]),
        ];
    }
}
