<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Help page built from the user guide (docs/18), so there is one source to keep current.
 * Everyone gets Part A; Part B (administration) only users with an admin permission.
 */
class HelpController extends Controller
{
    private const ADMIN_PERMISSIONS = ['users.manage', 'systems.manage', 'announcements.manage', 'audit.view'];

    public function __invoke(Request $request): Response
    {
        $path = base_path('docs/18-USER-GUIDE.md');
        $guide = is_file($path) ? (string) file_get_contents($path) : '';
        $user = $request->user();
        $isAdmin = $user->isSuperAdmin() || collect(self::ADMIN_PERMISSIONS)->contains(fn (string $p) => $user->hasPermission($p));

        $sections = array_filter([
            $this->section($guide, '## Part A', '## Part B'),
            $isAdmin ? $this->section($guide, '## Part B', '## Not available yet') : null,
        ]);

        return Inertia::render('help/Index', [
            // Our own file, but rendered with raw HTML stripped and unsafe links refused all the same.
            'html' => Str::markdown(implode("\n\n", $sections), ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            'supportContact' => config('cpsu.support_contact'),
        ]);
    }

    /** The guide from $start up to (not including) $end, without the trailing rule; empty if a heading was renamed. */
    private function section(string $guide, string $start, string $end): string
    {
        if (! str_contains($guide, $start) || ! str_contains($guide, $end)) {
            return '';
        }

        return $start.rtrim(Str::betweenFirst($guide, $start, $end), "-\r\n ");
    }
}
