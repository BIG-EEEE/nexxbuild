<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Permanent redirects between internal paths. Rules created by a slug change appear here too, and
 * can be switched off or removed. Safety (internal paths only, no loops) is enforced by the Redirect
 * model on every save, so this screen cannot store an unsafe rule either. Access is gated by the
 * `manage-website` permission on the route group.
 */
class RedirectController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Portal/Admin/Redirects/Index', [
            'redirects' => Redirect::query()->orderBy('from_path')->get(['id', 'from_path', 'to_path', 'status_code', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:255', 'unique:redirects,from_path'],
            'to_path' => ['required', 'string', 'max:255'],
            'status_code' => ['sometimes', 'integer', 'in:301,302,307,308'],
        ]);

        $this->save(fn () => Redirect::create($data));

        return back()->with('success', 'Redirect added.');
    }

    public function update(Request $request, Redirect $redirect): RedirectResponse
    {
        $data = $request->validate([
            'to_path' => ['sometimes', 'string', 'max:255'],
            'status_code' => ['sometimes', 'integer', 'in:301,302,307,308'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->save(fn () => $redirect->update($data));

        return back()->with('success', 'Redirect updated.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $redirect->delete();

        return back()->with('success', 'Redirect removed.');
    }

    /** Turns the model's safety refusals into an error beside the form. */
    private function save(\Closure $write): void
    {
        try {
            $write();
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['to_path' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            // The same path with a trailing slash is the same rule once normalised.
            throw ValidationException::withMessages(['from_path' => 'A redirect from this path already exists.']);
        }
    }
}
