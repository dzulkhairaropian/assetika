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

    public const FIELDS = [
        'requester' => ['sender' => 'requester_it_id', 'receiver' => 'internal_pic_id', 'witness' => 'requester_witness_id'],
        'logistics' => ['sender' => 'logistics_it_id', 'receiver' => 'logistics_recipient_id', 'witness' => 'logistics_witness_id'],
        'return' => ['sender' => 'return_sender_id', 'receiver' => 'return_receiver_id', 'witness' => 'return_witness_id'],
    ];

    protected $fillable = ['kind', 'number', 'parties', 'created_by', 'signed_path'];

    protected $casts = ['parties' => 'array'];
}
