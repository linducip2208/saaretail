<?php

namespace App\Models\Saas;

class SupportTicketMessage extends SaasModel
{
    protected $fillable = [
        'ticket_id', 'author_type', 'author_id', 'body', 'is_internal', 'attachment_path', 'attachment_name',
    ];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function ticket()
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }
}
