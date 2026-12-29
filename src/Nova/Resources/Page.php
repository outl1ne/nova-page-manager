<?php

namespace Outl1ne\PageManager\Nova\Resources;

use Laravel\Nova\Panel;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Outl1ne\PageManager\NPM;
use Laravel\Nova\Fields\Text;
use Outl1ne\PageManager\Template;
use Outl1ne\MultiselectField\Multiselect;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Http\Requests\ResourceIndexRequest;
use Outl1ne\PageManager\Nova\Fields\PageLinkField;
use Outl1ne\PageManager\Nova\Fields\PrefixSlugField;
use Outl1ne\PageManager\Nova\Fields\PageManagerField;
use Outl1ne\PageManager\Nova\Filters\TemplatesUniqueFilter;
use Outl1ne\PageManager\Nova\Filters\TemplatesExcludeFilter;
use Outl1ne\PageManager\Nova\Filters\TemplatesIncludeFilter;

class Page extends TemplateResource
{
    public static $title = 'name';
    public static $model = null;
    public static $displayInNavigation = false;
    public static $search = ['name', 'slug', 'template'];

    protected $type = 'page';



    // ------------------------------
    // Core resource setup
    // ------------------------------

    public function __construct($resource)
    {
        self::$model = NPM::getPageModel();
        parent::__construct($resource);
    }

    public static function newModel()
    {
        $model = empty(self::$model) ? NPM::getPageModel() : self::$model;
        return new $model;
    }

    public function title()
    {
        return "{$this->name} ({$this->slug})";
    }

    public function subtitle()
    {
        return implode(' · ', array_filter([
            $this->template?->name(request()),
            Arr::first($this->path),
        ]));
    }

    public static function label()
    {
        return __('novaPageManager.pageResourceLabel');
    }

    public static function singularLabel()
    {
        return __('novaPageManager.pageResourceSingularLabel');
    }



    // ------------------------------
    // Fields
    // ------------------------------

    public function fields(Request $request)
    {
        $firstLocale = array_keys(NPM::getLocales())[0] ?? null;
        [$pathPrefix, $pathSuffix] = $this->getPathPrefixAndSuffix();

        return [
            // Name field
            Text::make(__('novaPageManager.nameField'), 'name')
                ->translatable(NPM::getLocales(), ['fillOtherLocalesFrom' => $firstLocale])
                ->rulesFor($firstLocale, ['required', 'max:255'])
                ->showOnPreview(),

            // Slug on form views
            PrefixSlugField::make(__('novaPageManager.slugField'), 'slug')
                ->translatable(NPM::getLocales(), ['fillOtherLocalesFrom' => $firstLocale])
                ->from('name.*')
                ->onlyOnForms()
                ->pathPrefix($pathPrefix)
                ->pathSuffix($pathSuffix)
                ->rulesFor($firstLocale, ['required', 'max:255']),

            // Slug on index and detail views
            PageLinkField::make(__('novaPageManager.slugField'), 'path')
                ->exceptOnForms()
                ->withPageUrl(NPM::getBaseUrl($this->resource))
                ->translatable(NPM::getLocales())
                ->showOnPreview(),

            // Template selector
            Multiselect::make(__('novaPageManager.templateField'), 'template')
                ->options($this->getTemplateOptions(Template::TYPE_PAGE))
                ->singleSelect()
                ->indexCharDisplayLimit(255)
                ->rules('required')
                ->showOnPreview(),

            // Parent selector
            Multiselect::make('Parent page', 'parent_id')
                // Not displayed on index, where the options would be built again for each row
                ->options($request instanceof ResourceIndexRequest ? [] : $this->getParentOptions())
                ->singleSelect()
                ->hideFromIndex()
                ->hideFromDetail()
                ->nullable()
                ->showOnPreview(),

            // Page data panel
            Panel::make(__('novaPageManager.pageFieldsPanelName'), [
                PageManagerField::make(\Outl1ne\PageManager\Template::TYPE_PAGE)
                    ->withTemplate($this->template)
                    ->withSeoFields(NPM::getSeoFields())
                    ->hideWhenCreating(),
            ])
        ];
    }



    // --------------------
    // Page Manager Helpers
    // --------------------

    public function getParentOptions()
    {
        $pages = NPM::getPageModel()::all()->keyBy('id');

        // Set the parents in advance, so finding the paths wouldn't query them one by one
        $pages->each(fn ($page) => $page->setRelation('parent', $pages->get($page->parent_id)));

        return $pages
            ->reject(fn ($page) => $this->isSelfOrDescendant($page))
            ->map(function ($page) {
                $resource = new static($page);

                return [
                    'label' => $resource->title(),
                    'subtitle' => $resource->subtitle(),
                    // Allows searching by the name and slug in any language
                    'searchText' => implode(' ', array_unique(Arr::flatten([$page->getTranslations('name'), $page->getTranslations('slug')]))),
                ];
            });
    }

    /**
     * Pages can't be placed under themselves or their descendants, since that would create an endless loop.
     */
    protected function isSelfOrDescendant($page): bool
    {
        if (!$this->resource?->id) return false;
        while ($page && $page->id !== $this->resource->id) $page = $page->parent;
        return (bool) $page;
    }

    protected function getPathPrefixAndSuffix()
    {
        $pathPrefix = []; // translatable
        $pathSuffix = null;

        if ($this->resource?->id) {
            $path = $this->path ?? [];
            $locales = NPM::getLocales();
            $pathSuffix = $this->template?->pathSuffix();

            foreach ($locales as $key => $localeName) {
                // Explode path and remove page's own path + suffix if it has one
                $explodedPath = explode('/', $path[$key]);
                if (!empty($pathSuffix)) array_pop($explodedPath); // Remove suffix
                array_pop($explodedPath); // Remove own path
                $localePrefix = implode('/', $explodedPath);
                $pathPrefix[$key] = !empty($localePrefix) ? "{$localePrefix}/" : null;
            }
        }

        return [$pathPrefix, $pathSuffix];
    }

    public function filters(NovaRequest $request)
    {
        return [
            TemplatesUniqueFilter::make('pages'),
            TemplatesIncludeFilter::make('pages'),
            TemplatesExcludeFilter::make('pages'),
        ];
    }
}
