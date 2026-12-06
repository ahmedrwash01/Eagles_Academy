<x-layout::app :title="__('academy-pages::messages.page_title')">
    <x-ui::page-header :title="__('academy-pages::messages.page_title')" :subtitle="__('academy-pages::messages.page_subtitle')" />

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif
    @if (session('error'))
        <x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4">
            @include('academy-pages::partials.section-list', ['groups' => $groups, 'selectedKey' => $selected['definition']->key()])
        </div>
        <div class="lg:col-span-8 space-y-4">
            @if ($selected)
                @include('academy-pages::partials.section-editor', [
                    'definition' => $selected['definition'],
                    'section' => $selected['section'],
                    'fieldLang' => $fieldLang,
                ])
                @if ($selected['definition']->type() === 'collection')
                    @include('academy-pages::partials.items-table', [
                        'definition' => $selected['definition'],
                        'section' => $selected['section'],
                    ])
                @endif
            @endif
        </div>
    </div>
</x-layout::app>
