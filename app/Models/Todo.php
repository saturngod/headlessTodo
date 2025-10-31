<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Todo extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'due_date',
        'priority',
        'user_id',
        'folder_id',
        'completed',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'priority' => 'string',
        'completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the todo.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the folder that contains the todo.
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * Mark the todo as completed.
     */
    public function markAsCompleted(): void
    {
        $this->completed = true;
        $this->completed_at = now();
        $this->save();
    }

    /**
     * Mark the todo as incomplete.
     */
    public function markAsIncomplete(): void
    {
        $this->completed = false;
        $this->completed_at = null;
        $this->save();
    }

    /**
     * Toggle the completion status of the todo.
     */
    public function toggleCompletion(): void
    {
        if ($this->completed) {
            $this->markAsIncomplete();
        } else {
            $this->markAsCompleted();
        }
    }

    /**
     * Scope a query to only include completed todos.
     */
    public function scopeCompleted($query)
    {
        return $query->where('completed', true);
    }

    /**
     * Scope a query to only include incomplete todos.
     */
    public function scopeIncomplete($query)
    {
        return $query->where('completed', false);
    }

    /**
     * Get the human-readable completion status.
     */
    public function getCompletionStatusAttribute(): string
    {
        return $this->completed ? 'Completed' : 'Pending';
    }
}