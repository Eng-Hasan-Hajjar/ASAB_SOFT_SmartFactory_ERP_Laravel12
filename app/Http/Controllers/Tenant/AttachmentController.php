<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The ONLY way to read a stored file: tenant-scoped route binding + policy
 * (identity, factory, permission, confidentiality, record access).
 */
class AttachmentController extends Controller
{
    public function download(Attachment $attachment, AttachmentService $files): StreamedResponse
    {
        // Same 404 for "not allowed" and "does not exist" — no existence leak.
        abort_unless(Gate::allows('download', $attachment), 404);

        return $files->download($attachment);
    }

    public function destroy(Attachment $attachment, AttachmentService $files): RedirectResponse
    {
        abort_unless(Gate::allows('delete', $attachment), 403);
        $files->remove($attachment);

        return back()->with('status', __('Removed.'));
    }
}
