<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        session([SetLocale::SESSION_KEY => $locale]);

        if (Auth::check()) {
            Auth::user()->forceFill(['locale' => $locale])->save();
        }

        // Only ever return to a path on this host. The URL is rebuilt from its
        // parts so look-alike hosts and protocol-relative paths cannot escape.
        $target = $request->query('redirect');
        $parts = is_string($target) ? parse_url($target) : false;

        if ($parts && ($parts['host'] ?? null) === $request->getHost()) {
            $path = '/'.ltrim(str_replace('\\', '/', $parts['path'] ?? ''), '/');
            parse_str($parts['query'] ?? '', $query);
            unset($query['lang']);

            return redirect()->to($path.($query ? '?'.http_build_query($query) : ''));
        }

        return redirect()->route('home');
    }
}
