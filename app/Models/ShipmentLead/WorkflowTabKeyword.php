<?php

namespace App\Models\ShipmentLead;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowTabKeyword extends Model
{
    use HasFactory;

    protected $table = 'workflow_tab_keywords';

    protected $fillable = [
        'workflow_tab_id',
        'keyword',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tab()
    {
        return $this->belongsTo(WorkflowTab::class, 'workflow_tab_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
