<?php

namespace App\Models\Saas;

class SupportTicket extends SaasModel
{
    protected $fillable = [
        'tenant_id', 'subject', 'category', 'priority', 'status',
        'opened_by_type', 'opened_by_id', 'assigned_to_saas_user_id',
        'last_reply_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function messages()
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id')->orderBy('id');
    }

    public function assignee()
    {
        return $this->belongsTo(SaasUser::class, 'assigned_to_saas_user_id');
    }
}
