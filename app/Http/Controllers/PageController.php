<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        if (! $page->is_active) {
            throw new NotFoundHttpException;
        }

        return view('pages.show', ['page' => $page]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'groups' => Faq::active()->orderBy('sort_order')->get()->groupBy('category'),
        ]);
    }
}
