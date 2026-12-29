<?php

namespace Outl1ne\PageManager\Nova\Filters;

use Illuminate\Support\Arr;
use Laravel\Nova\Http\Requests\NovaRequest as Request;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Outl1ne\PageManager\NPM;
use Outl1ne\NovaMultiselectFilter\MultiselectFilter;

class TemplatesUniqueFilter extends MultiselectFilter
{
    public $name = 'Unique';

    protected $type = 'pages';

    public function __construct(string $type = 'pages')
    {
        $this->type = $type;
        $this->singleSelect();
    }

    public function apply(Request $request, Builder $query, mixed $value) : Builder
    {
        $value = Arr::first(Arr::wrap($value)); // Is sent as an array even with singleSelect()
        if (empty($value)) return $query;

        $uniqueTemplates = $this->getUniqueTemplates();

        if ($value === 'unique') return $query->whereIn('template', $uniqueTemplates);
        return $query->whereNotIn('template', $uniqueTemplates);
    }

    public function options(Request $request)
    {
        return [
            'unique' => 'Unique templates only',
            'non-unique' => 'Non-unique templates only',
        ];
    }

    protected function getUniqueTemplates()
    {
        $templates = $this->type === 'pages' ? NPM::getPageTemplates() : NPM::getRegionTemplates();
        $templates = array_filter($templates, fn ($t) => $t['unique'] ?? false);
        return array_keys($templates);
    }
}
