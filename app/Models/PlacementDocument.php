<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlacementDocument extends Model
{
    public const HANDOVERS = ['requester' => 'REQ', 'logistics' => 'LOG', 'sales' => 'SAL'];

    // Forms opened before handover selection was introduced posted this pair.
    public const LEGACY_PAIR = ['requester', 'logistics'];

    public const LABELS = [
        'requester' => 'IT to requester',
        'logistics' => 'IT to logistics',
        'sales' => 'Sales to customer PIC',
        'return' => 'Return to IT',
    ];

    // The original witness key belongs to the left (sender) column on existing documents.
    public const WITNESS_SIDES = [
        'witness' => ['requester' => 'IT', 'logistics' => 'IT', 'sales' => 'Sales', 'return' => 'Returner'],
        'receiver_witness' => ['requester' => 'Requester', 'logistics' => 'Logistics', 'return' => 'IT'],
        'finance_witness' => ['requester' => 'Finance', 'logistics' => 'Finance', 'sales' => 'Finance'],
        'legal_witness' => ['requester' => 'Legal', 'logistics' => 'Legal', 'sales' => 'Legal'],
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
        'sales' => [
            'sender' => 'sales_sender_id', 'receiver' => 'sales_customer_pic',
            'witness' => 'sales_witness_id',
            'finance_witness' => 'sales_finance_witness_id',
            'legal_witness' => 'sales_legal_witness_id',
        ],
        'return' => [
            'sender' => 'return_sender_id', 'receiver' => 'return_receiver_id',
            'witness' => 'return_witness_id', 'receiver_witness' => 'return_receiver_witness_id',
        ],
    ];

    protected $fillable = ['kind', 'number', 'parties', 'created_by', 'signed_path'];

    protected $casts = ['parties' => 'array'];

    public static function allowsInactiveEmployee(string $kind, string $role): bool
    {
        return isset(self::WITNESS_SIDES[$role][$kind]) || ($kind === 'sales' && $role === 'sender');
    }

    public function contactName(): string
    {
        return $this->parties[$this->kind === 'sales' ? 'sender' : 'receiver']['name'];
    }
}
