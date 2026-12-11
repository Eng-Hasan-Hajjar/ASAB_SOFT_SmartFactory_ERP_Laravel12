<?php

namespace Tests\Feature\Phase02;

use App\Models\Attachment;
use App\Models\Correspondence;
use App\Models\CorrespondenceAction;
use App\Models\CorrespondenceAssignment;
use App\Models\OrgUnit;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CorrespondenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

/** PH02-04 — F05 workflow, confidentiality, private attachments, isolation. */
class CorrespondenceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->tenant = $this->createFactory();
        $this->owner = $this->ownerOf($this->tenant);
    }

    private function make(array $attrs = [], ?User $by = null, bool $register = true): Correspondence
    {
        return $this->inTenant($this->tenant, fn () => app(CorrespondenceService::class)->create(array_merge([
            'type' => 'incoming', 'title' => 'Letter '.uniqid(), 'correspondence_date' => today()->toDateString(),
            'priority' => 'normal', 'confidentiality' => 'normal',
        ], $attrs), $by ?? $this->owner, $register));
    }

    private function payload(array $o = []): array
    {
        return array_merge(['type' => 'incoming', 'title' => 'Supplier letter', 'subject' => 'Prices', 'body' => 'Body text', 'sender_name' => 'Supplier X',
            'correspondence_date' => today()->toDateString(), 'priority' => 'high', 'confidentiality' => 'normal'], $o);
    }

    public function test_reference_numbers_are_unique_sequential_and_per_factory(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'correspondence'), $this->payload(['register' => 1]))->assertRedirect();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'correspondence'), $this->payload())->assertRedirect();

        $year = now()->format('Y');
        $refs = Correspondence::withoutTenancy()->where('tenant_id', $this->tenant->id)->orderBy('id')->pluck('reference_no')->all();
        $this->assertSame(["IN-$year-00001", "IN-$year-00002"], $refs);
        $this->assertSame(['registered', 'draft'], Correspondence::withoutTenancy()->orderBy('id')->pluck('status')->all());

        $other = $this->createFactory();
        $this->actingAs($this->ownerOf($other))->post($this->factoryUrl($other, 'correspondence'), $this->payload());
        $this->assertSame("IN-$year-00001", Correspondence::withoutTenancy()->where('tenant_id', $other->id)->value('reference_no'));
    }

    public function test_full_workflow_register_assign_receive_reply_close_archive(): void
    {
        $unit = $this->inTenant($this->tenant, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'المشتريات', 'name_en' => 'Purchasing']));
        $clerkUser = $this->memberWith($this->tenant, ['correspondence.view', 'correspondence.reply']);
        $clerk = $this->employeeIn($this->tenant, ['org_unit_id' => $unit->id], $clerkUser);
        $c = $this->make();

        $url = fn ($p = '') => $this->factoryUrl($this->tenant, "correspondence/{$c->id}".$p);

        $this->actingAs($this->owner)->post($url('/assign'), ['employee_id' => $clerk->id, 'org_unit_id' => $unit->id, 'instructions' => 'Prepare a reply', 'due_date' => today()->addDays(3)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('assigned', $c->fresh()->status);

        // The assignee confirms receipt (no assign permission needed).
        $this->actingAs($clerkUser)->post($url('/transition'), ['action' => 'receive'])->assertSessionHasNoErrors();
        $this->assertSame('received', $c->fresh()->status);
        $assignment = $c->fresh()->assignments()->withoutGlobalScopes()->first();
        $this->assertSame('received', $assignment->status);
        $this->assertSame($clerkUser->id, $assignment->received_by);

        $this->actingAs($clerkUser)->post($url('/transition'), ['action' => 'start'])->assertSessionHasNoErrors();
        $this->actingAs($clerkUser)->post($url('/reply'), ['body' => 'Prices accepted'])->assertSessionHasNoErrors();
        $this->assertSame('replied', $c->fresh()->status);

        // Closing needs correspondence.close.
        $this->actingAs($clerkUser)->post($url('/transition'), ['action' => 'close'])->assertForbidden();
        $this->actingAs($this->owner)->post($url('/transition'), ['action' => 'close'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($url('/transition'), ['action' => 'archive'])->assertSessionHasNoErrors();
        $this->assertSame('archived', $c->fresh()->status);
        $this->assertNotNull($c->fresh()->archived_at);

        $actions = CorrespondenceAction::withoutTenancy()->where('correspondence_id', $c->id)->orderBy('id')->pluck('action')->all();
        $this->assertSame(['created', 'register', 'assigned', 'receive', 'start', 'reply', 'close', 'archive'], $actions);

        // Archived items leave the default list but stay searchable in the archive.
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'correspondence'))->assertDontSee($c->reference_no);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'correspondence?status=archived'))->assertSee($c->reference_no);
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $c = $this->make([], null, register: false); // draft
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/transition"), ['action' => 'archive'])->assertForbidden();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/transition"), ['action' => 'register'])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/transition"), ['action' => 'register'])->assertForbidden();
    }

    public function test_reassignment_supersedes_the_previous_assignment(): void
    {
        $a = $this->employeeIn($this->tenant);
        $b = $this->employeeIn($this->tenant);
        $c = $this->make();
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/assign"), ['employee_id' => $a->id]);
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/assign"), ['employee_id' => $b->id, 'replace' => 1]);

        $statuses = CorrespondenceAssignment::withoutTenancy()->orderBy('id')->pluck('status')->all();
        $this->assertSame(['superseded', 'pending'], $statuses);
    }

    public function test_view_permission_alone_never_reveals_confidential_items(): void
    {
        $normal = $this->make(['title' => 'Public notice']);
        $confidential = $this->make(['title' => 'Board salaries', 'confidentiality' => 'confidential', 'keywords' => 'secretword']);
        $topSecret = $this->make(['title' => 'Acquisition plan', 'confidentiality' => 'top_secret']);
        $reader = $this->memberWith($this->tenant, ['correspondence.view', 'correspondence.export']);

        $this->actingAs($reader)->get($this->factoryUrl($this->tenant, 'correspondence'))->assertSee('Public notice')->assertDontSee('Board salaries')->assertDontSee('Acquisition plan');
        $this->actingAs($reader)->get($this->factoryUrl($this->tenant, 'correspondence?q=secretword'))->assertDontSee('Board salaries');
        $this->actingAs($reader)->get($this->factoryUrl($this->tenant, "correspondence/{$confidential->id}"))->assertForbidden();
        $this->actingAs($reader)->get($this->factoryUrl($this->tenant, "correspondence/{$topSecret->id}/print"))->assertForbidden();

        $csv = $this->actingAs($reader)->get($this->factoryUrl($this->tenant, 'correspondence/export'))->streamedContent();
        $this->assertStringContainsString($normal->reference_no, $csv);
        $this->assertStringNotContainsString('Board salaries', $csv);
        $this->assertStringNotContainsString('Acquisition plan', $csv);
    }

    public function test_confidential_visible_to_involved_unit_but_top_secret_only_to_named_people(): void
    {
        $unit = $this->inTenant($this->tenant, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'مالية', 'name_en' => 'Finance']));
        $unitMemberUser = $this->memberWith($this->tenant, ['correspondence.view']);
        $this->employeeIn($this->tenant, ['org_unit_id' => $unit->id], $unitMemberUser);
        $namedUser = $this->memberWith($this->tenant, ['correspondence.view']);
        $named = $this->employeeIn($this->tenant, ['org_unit_id' => $unit->id], $namedUser);

        $conf = $this->make(['title' => 'Finance confidential', 'confidentiality' => 'confidential', 'responsible_org_unit_id' => $unit->id]);
        $ts = $this->make(['title' => 'Finance top secret', 'confidentiality' => 'top_secret', 'responsible_org_unit_id' => $unit->id, 'responsible_employee_id' => $named->id]);

        $this->actingAs($unitMemberUser)->get($this->factoryUrl($this->tenant, "correspondence/{$conf->id}"))->assertOk();
        $this->actingAs($unitMemberUser)->get($this->factoryUrl($this->tenant, "correspondence/{$ts->id}"))->assertForbidden();
        $this->actingAs($unitMemberUser)->get($this->factoryUrl($this->tenant, 'correspondence'))->assertSee('Finance confidential')->assertDontSee('Finance top secret');

        $this->actingAs($namedUser)->get($this->factoryUrl($this->tenant, "correspondence/{$ts->id}"))->assertOk();

        // Clearance permissions.
        $cleared = $this->memberWith($this->tenant, ['correspondence.view', 'correspondence.confidential_view']);
        $this->actingAs($cleared)->get($this->factoryUrl($this->tenant, "correspondence/{$conf->id}"))->assertOk();
        $this->actingAs($cleared)->get($this->factoryUrl($this->tenant, "correspondence/{$ts->id}"))->assertForbidden();
        $tsCleared = $this->memberWith($this->tenant, ['correspondence.view', 'correspondence.top_secret_view']);
        $this->actingAs($tsCleared)->get($this->factoryUrl($this->tenant, "correspondence/{$ts->id}"))->assertOk();
    }

    public function test_assignment_grants_access_to_the_assignee_only_while_active(): void
    {
        $user = $this->memberWith($this->tenant, ['correspondence.view']);
        $employee = $this->employeeIn($this->tenant, [], $user);
        $other = $this->employeeIn($this->tenant);
        $c = $this->make(['confidentiality' => 'confidential']);

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/assign"), ['employee_id' => $employee->id]);
        $this->actingAs($user)->get($this->factoryUrl($this->tenant, "correspondence/{$c->id}"))->assertOk();

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$c->id}/assign"), ['employee_id' => $other->id, 'replace' => 1]);
        $this->actingAs($user)->get($this->factoryUrl($this->tenant, "correspondence/{$c->id}"))->assertForbidden();
    }

    public function test_attachments_are_private_and_follow_the_record_access(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'correspondence'), $this->payload([
            'confidentiality' => 'confidential', 'title' => 'With file',
            'files' => [UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n%x\n")],
        ]))->assertRedirect();

        $file = Attachment::withoutTenancy()->firstOrFail();
        $this->assertSame('local', $file->disk);
        $this->assertStringStartsWith('tenants/'.$this->tenant->id.'/correspondence/', $file->path);
        $this->assertFalse(str_starts_with(Storage::disk('local')->path($file->path), public_path()));
        Storage::disk('local')->assertExists($file->path);

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "attachments/{$file->id}"))->assertOk()->assertDownload('scan.pdf');

        // A reader without clearance, and another factory, both get 404.
        $reader = $this->memberWith($this->tenant, ['correspondence.view']);
        $this->actingAs($reader)->get($this->factoryUrl($this->tenant, "attachments/{$file->id}"))->assertNotFound();
        $other = $this->createFactory();
        $this->actingAs($this->ownerOf($other))->get($this->factoryUrl($other, "attachments/{$file->id}"))->assertNotFound();
    }

    public function test_dangerous_or_disguised_uploads_are_rejected(): void
    {
        $c = $this->make();
        $url = $this->factoryUrl($this->tenant, "correspondence/{$c->id}/attachments");

        $this->actingAs($this->owner)->post($url, ['file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')])->assertSessionHasErrors('file');
        $this->actingAs($this->owner)->post($url, ['file' => UploadedFile::fake()->createWithContent('report.php.pdf', "%PDF-1.4\n")])->assertSessionHasErrors('file');
        // A Windows executable renamed to .pdf: a REAL upload, so the server sniffs the content (finfo).
        $exe = tempnam(sys_get_temp_dir(), 'exe');
        file_put_contents($exe, 'MZ'.str_repeat("\x90", 64)."\x50\x45\0\0".str_repeat("\0", 512));
        $this->actingAs($this->owner)->post($url, ['file' => new UploadedFile($exe, 'invoice.pdf', null, null, true)])->assertSessionHasErrors('file');
        $this->actingAs($this->owner)->post($url, ['file' => UploadedFile::fake()->create('huge.pdf', config('erp.attachments.max_kb') + 10, 'application/pdf')])->assertSessionHasErrors('file');
        $this->assertSame(0, Attachment::withoutTenancy()->count());

        $this->actingAs($this->owner)->post($url, ['file' => UploadedFile::fake()->createWithContent('notes.txt', 'plain text')])->assertSessionHasNoErrors();
        $this->assertSame(1, Attachment::withoutTenancy()->count());
    }

    public function test_cross_factory_records_are_unreachable(): void
    {
        $other = $this->createFactory();
        $foreign = $this->inTenant($other, fn () => app(CorrespondenceService::class)->create([
            'type' => 'incoming', 'title' => 'Foreign letter', 'correspondence_date' => today()->toDateString(), 'priority' => 'normal', 'confidentiality' => 'normal',
        ], $this->ownerOf($other), true));

        foreach (['', '/print', '/edit'] as $suffix) {
            $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "correspondence/{$foreign->id}{$suffix}"))->assertNotFound();
        }
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$foreign->id}/transition"), ['action' => 'close'])->assertNotFound();

        // Linking by a reference that exists only in another factory reveals nothing.
        $mine = $this->make();
        $foreign2 = $this->inTenant($other, fn () => app(CorrespondenceService::class)->create([
            'type' => 'incoming', 'title' => 'Foreign 2', 'correspondence_date' => today()->toDateString(), 'priority' => 'normal', 'confidentiality' => 'normal',
        ], $this->ownerOf($other), true));
        $this->assertSame(0, Correspondence::withoutTenancy()->where('tenant_id', $this->tenant->id)->where('reference_no', $foreign2->reference_no)->count());
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "correspondence/{$mine->id}/link"), ['related_reference' => $foreign2->reference_no])->assertSessionHasErrors('related_reference');
        // Using a foreign parent id in the form is refused.
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'correspondence'), $this->payload(['parent_id' => $foreign->id]))->assertSessionHasErrors('parent_id');
    }

    public function test_follow_up_correspondence_is_linked_and_timeline_is_immutable(): void
    {
        $original = $this->make(['title' => 'Original request']);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "correspondence/create?parent={$original->id}"))->assertOk()->assertSee('Original request');
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'correspondence'), $this->payload(['type' => 'outgoing', 'title' => 'Our answer', 'parent_id' => $original->id]))->assertRedirect();

        $answer = Correspondence::withoutTenancy()->where('title', 'Our answer')->firstOrFail();
        $this->assertSame($original->id, $answer->parent_id);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "correspondence/{$original->id}"))->assertSee($answer->reference_no);

        $action = CorrespondenceAction::withoutTenancy()->firstOrFail();
        $this->expectException(LogicException::class);
        $action->update(['body' => 'rewritten']);
    }

    public function test_general_audit_log_does_not_leak_confidential_content(): void
    {
        $this->make(['title' => 'Very secret title', 'body' => 'secret body', 'confidentiality' => 'top_secret']);
        $auditor = $this->memberWith($this->tenant, ['audit.view']);

        $this->actingAs($auditor)->get($this->factoryUrl($this->tenant, 'audit'))->assertOk()->assertDontSee('Very secret title')->assertDontSee('secret body');
    }

    public function test_overdue_filter_and_print(): void
    {
        $late = $this->make(['title' => 'Late one', 'due_date' => today()->subDay()->toDateString()]);
        $this->make(['title' => 'Fine one', 'due_date' => today()->addDays(5)->toDateString()]);

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'correspondence?overdue=1'))->assertSee('Late one')->assertDontSee('Fine one');
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "correspondence/{$late->id}/print"))->assertOk()->assertSee($late->reference_no);
    }
}
