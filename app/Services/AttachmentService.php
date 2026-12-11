<?php

namespace App\Services;

use App\Models\Attachment;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores files on the PRIVATE disk under tenants/{tenant}/... with a random
 * name (the original name is metadata only), and streams them back only
 * after the caller has authorized the download.
 */
class AttachmentService
{
    /** Name fragments that are never accepted, even inside a double extension. */
    public const BLOCKED_FRAGMENTS = ['.php', '.phtml', '.phar', '.exe', '.bat', '.cmd', '.sh', '.js', '.html', '.htm', '.svg', '.dll', '.msi', '.jar', '.com', '.scr', '.vbs', '.ps1'];

    public function __construct(protected TenantContext $context, protected AuditLogger $audit) {}

    /** Validation rules for an uploaded file field. */
    public static function rules(): array
    {
        $ext = implode(',', config('erp.attachments.extensions'));

        return [
            'file',
            'max:'.config('erp.attachments.max_kb'),
            'mimes:'.$ext,       // content sniffing must map to an allowed type
            'extensions:'.$ext,  // the client extension must be allowed too
            function (string $attribute, mixed $value, Closure $fail) {
                if ($value instanceof UploadedFile) {
                    $name = Str::lower($value->getClientOriginalName());
                    foreach (self::BLOCKED_FRAGMENTS as $bad) {
                        if (str_contains($name, $bad)) {
                            $fail(__('This file type is not allowed.'));

                            return;
                        }
                    }
                }
            },
        ];
    }

    public function store(UploadedFile $file, Model $owner, ?string $category = null): Attachment
    {
        $tenantId = $this->context->id();
        $disk = config('erp.attachments.disk', 'local');
        $extension = Str::lower($file->getClientOriginalExtension());
        $directory = sprintf('tenants/%d/%s/%s', $tenantId, $owner->getMorphClass(), now()->format('Y/m'));
        $path = $file->storeAs($directory, Str::uuid()->toString().'.'.$extension, ['disk' => $disk]);

        $attachment = Attachment::create([
            'attachable_type' => $owner->getMorphClass(),
            'attachable_id' => $owner->getKey(),
            'category' => $category,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $this->safeName($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => auth()->id(),
        ]);

        $this->audit->log('attachment.uploaded', $owner, [], [], ['attachment_id' => $attachment->id]);

        return $attachment;
    }

    /** Stream a file the caller has ALREADY authorized. */
    public function download(Attachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $this->audit->log('attachment.downloaded', $attachment->attachable, [], [], ['attachment_id' => $attachment->id]);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function remove(Attachment $attachment): void
    {
        // Soft delete: the file is kept so the action can be audited/restored.
        $attachment->delete();
        $this->audit->log('attachment.removed', $attachment->attachable, [], [], ['attachment_id' => $attachment->id]);
    }

    protected function safeName(string $name): string
    {
        $name = str_replace(['/', '\\', "\0", '..'], '_', $name);

        return Str::limit(trim($name) !== '' ? $name : 'file', 200, '');
    }
}
