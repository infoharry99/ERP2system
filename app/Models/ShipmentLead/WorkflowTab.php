<?php

namespace App\Models\ShipmentLead;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowTab extends Model
{
    use HasFactory;

    protected $table = 'workflow_tabs';

    protected $fillable = [
        'slug',
        'name',
        'icon',
        'color',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function keywords()
    {
        return $this->hasMany(WorkflowTabKeyword::class, 'workflow_tab_id')->orderBy('id');
    }

    public function activeKeywords()
    {
        return $this->hasMany(WorkflowTabKeyword::class, 'workflow_tab_id')
            ->where('is_active', true)
            ->orderBy('id');
    }

    public static function getSidebarTabs()
    {
        return static::with('activeKeywords')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Return active workflow tabs with their live matching Lead counts.
     */
    public static function getTabsWithCounts(): array
    {
        return static::getSidebarTabs()->map(function (self $tab) {
            $keywords = $tab->activeKeywords->pluck('keyword')->all();
            $count = Lead::matchingTabKeywords($keywords)->count();

            return [
                'id' => $tab->id,
                'slug' => $tab->slug,
                'name' => $tab->name,
                'icon' => $tab->icon,
                'color' => $tab->color,
                'keywords_count' => count($keywords),
                'count' => $count,
            ];
        })->all();
    }

    /**
     * Check if a subject string matches a given keyword/phrase.
     * Short tokens (<= 3 chars, like "PO") use word-boundary matching so "Proposal" does not match "PO".
     */
    public static function subjectMatchesKeyword(string $subject, string $keyword): bool
    {
        $kw = trim($keyword);
        if ($kw === '' || trim($subject) === '') {
            return false;
        }

        if (mb_strlen($kw) <= 3 && ctype_alnum($kw)) {
            return (bool) preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $subject);
        }

        return stripos($subject, $kw) !== false;
    }

    /**
     * Check if a subject matches any active keyword across all active workflow tabs.
     */
    public static function subjectMatchesAnyTab(string $subject): bool
    {
        if (trim($subject) === '') {
            return false;
        }

        $keywords = WorkflowTabKeyword::query()
            ->where('is_active', true)
            ->whereHas('tab', fn ($q) => $q->where('is_active', true))
            ->pluck('keyword');

        foreach ($keywords as $kw) {
            if (static::subjectMatchesKeyword($subject, $kw)) {
                return true;
            }
        }

        return false;
    }
}
