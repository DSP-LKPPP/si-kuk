<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Support\SupportTicketArea;
use App\Enums\Support\SupportTicketCategory;
use App\Enums\Support\SupportTicketStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = ['category', 'area', 'subject', 'message', 'details', 'status', 'admin_response', 'handled_by', 'handled_at'];

    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return [
            'category' => SupportTicketCategory::class,
            'area' => SupportTicketArea::class,
            'details' => 'array',
            'status' => SupportTicketStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
