<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlacementDocument extends Model
{
    public const HANDOVERS = ['requester' => 'REQ', 'logistics' => 'LOG'];

    public const LABELS = [
        'requester' => 'IT to requester',
        'logistics' => 'IT to logistics',
        'return' => 'Return to IT',
    ];

    // The original witness key belongs to the left (sender) column on existing documents.
    public const WITNESS_SIDES = [
        'witness' => ['requester' => 'IT', 'logistics' => 'IT', 'return' => 'Returner'],
        'receiver_witness' => ['requester' => 'Requester', 'logistics' => 'Logistics', 'return' => 'IT'],
        'finance_witness' => ['requester' => 'Finance', 'logistics' => 'Finance'],
        'legal_witness' => ['requester' => 'Legal', 'logistics' => 'Legal'],
    ];

    public const FIELDS = [
        'requester' => [
            'sender' => 'requester_it_id', 'receiver' => 'internal_pic_id',
            'witness' => 'requester_witness_id', 'receiver_witness' => 'requester_receiver_witness_id',
            'finance_witness' => 'requester_finance_witness_id',
            'legal_witness' => 'requester_legal_witness_id',
        ],
        'logistics' => [
            'sender' => 'logistics_it_id', 'receiver' => 'logistics_recipient_id',
            'witness' => 'logistics_witness_id', 'receiver_witness' => 'logistics_receiver_witness_id',
            'finance_witness' => 'logistics_finance_witness_id',
            'legal_witness' => 'logistics_legal_witness_id',
        ],
        'return' => [
            'sender' => 'return_sender_id', 'receiver' => 'return_receiver_id',
            'witness' => 'return_witness_id', 'receiver_witness' => 'return_receiver_witness_id',
        ],
    ];

    protected $fillable = ['kind', 'number', 'parties', 'created_by', 'signed_path'];

    protected $casts = ['parties' => 'array'];
}
