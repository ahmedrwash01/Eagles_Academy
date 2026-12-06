<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Http\Controllers;

use App\Modules\AcademyPages\Queries\SectionDetail;
use App\Modules\AcademyPages\Queries\SectionList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AcademyPagesController
{
    public function __invoke(Request $request, SectionList $list, SectionDetail $detail): View
    {
        $groups = $list->grouped();
        $firstKey = $groups['header'][0]['definition']->key();
        $sectionKey = $request->string('section')->toString() ?: $firstKey;
        $selected = $detail->find($sectionKey) ?? $detail->find($firstKey);
        $lang = $request->string('lang')->toString() === 'en' ? 'en' : 'ar';

        return view('academy-pages::index', [
            'groups' => $groups,
            'selected' => $selected,
            'fieldLang' => $lang,
        ]);
    }
}
