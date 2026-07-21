<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    const STATUSES = ['Todo', 'In Progress', 'In Review', 'Done', 'Cancelled'];
    const PRIORITIES = ['Low', 'Medium', 'High', 'Urgent'];

    protected $fillable = [
        'title', 'description', 'status', 'priority', 'due_date', 'assigned_to',
        'project_id', 'tags', 'user_id',
    ];

    protected $casts = [
        'due_date' => 'date',
        'tags' => 'array',
    ];

    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => is_string($value) ? trim($value) : $value,
        );
    }

    protected function priority(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => is_string($value) ? trim($value) : $value,
        );
    }

    public function scopeStatus($query, $status)
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopePriority($query, $priority)
    {
        return $priority ? $query->where('priority', $priority) : $query;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class)->latest();
    }
}