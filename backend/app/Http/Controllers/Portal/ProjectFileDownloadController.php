<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ProjectFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared download endpoint — the private `local` disk means this is the
 * only way to ever reach a project file's bytes; ProjectFilePolicy::view
 * covers both staff and the owning client (M8 §16/§17).
 */
class ProjectFileDownloadController extends Controller
{
    public function __invoke(ProjectFile $project_file): StreamedResponse
    {
        $this->authorize('view', $project_file);

        return $project_file->download();
    }
}
