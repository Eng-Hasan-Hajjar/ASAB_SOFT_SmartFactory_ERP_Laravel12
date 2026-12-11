<?php

namespace Tests\Feature\Phase02;

use App\Models\Attachment;
use App\Models\FacilityNode;
use App\Models\OrgUnit;
use App\Models\Position;
use App\Models\TechnicalDocument;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** PH02-02 — F12 organizational & technical structure. */
class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createFactory();
        $this->owner = $this->ownerOf($this->tenant);
    }

    private function unit(array $attrs = []): OrgUnit
    {
        return $this->inTenant($this->tenant, fn () => OrgUnit::create(array_merge(['type' => 'department', 'name_ar' => 'قسم', 'name_en' => 'Dept'], $attrs)));
    }

    public function test_create_nested_units_and_show_tree_and_chart(): void
    {
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'org-units'), [
            'type' => 'directorate', 'name_ar' => 'الإدارة العامة', 'name_en' => 'Head Office', 'code' => 'HO',
        ])->assertRedirect();
        $root = $this->inTenant($this->tenant, fn () => OrgUnit::where('code', 'HO')->firstOrFail());

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'org-units'), [
            'type' => 'department', 'name_ar' => 'الإنتاج', 'name_en' => 'Production', 'code' => 'PRD', 'parent_id' => $root->id,
        ])->assertRedirect();
        $child = $this->inTenant($this->tenant, fn () => OrgUnit::where('code', 'PRD')->firstOrFail());
        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'org-units'), [
            'type' => 'section', 'name_ar' => 'البثق', 'name_en' => 'Extrusion', 'code' => 'EXT', 'parent_id' => $child->id,
        ])->assertRedirect();

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'org-units'))->assertOk()->assertSee('الإدارة العامة')->assertSee('البثق');
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'org-units/chart'))->assertOk()
            ->assertSee('data-test="org-chart"', false)->assertSee('البثق');
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "org-units/{$child->id}"))->assertOk()->assertSee('الإدارة العامة');
    }

    public function test_circular_parent_is_refused_over_http_and_in_the_model(): void
    {
        $a = $this->unit(['code' => 'A']);
        $b = $this->unit(['code' => 'B', 'parent_id' => $a->id]);
        $c = $this->unit(['code' => 'C', 'parent_id' => $b->id]);

        // A under its own grandchild.
        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "org-units/{$a->id}"), [
            'type' => 'department', 'name_ar' => 'A', 'name_en' => 'A', 'code' => 'A', 'parent_id' => $c->id,
        ])->assertSessionHasErrors('parent_id');
        $this->assertNull($a->fresh()->parent_id);

        $this->expectException(ValidationException::class);
        $this->inTenant($this->tenant, fn () => $a->update(['parent_id' => $a->id]));
    }

    public function test_position_reporting_line_cannot_loop(): void
    {
        [$p1, $p2] = $this->inTenant($this->tenant, function () {
            $p1 = Position::create(['name_ar' => 'مدير', 'name_en' => 'Manager']);
            $p2 = Position::create(['name_ar' => 'مشرف', 'name_en' => 'Supervisor', 'reports_to_id' => $p1->id]);

            return [$p1, $p2];
        });

        $this->actingAs($this->owner)->put($this->factoryUrl($this->tenant, "positions/{$p1->id}"), [
            'name_ar' => 'مدير', 'name_en' => 'Manager', 'reports_to_id' => $p2->id, 'headcount' => 1,
        ])->assertSessionHasErrors('reports_to_id');
    }

    public function test_cross_factory_ids_are_rejected_as_parents_and_managers(): void
    {
        $other = $this->createFactory();
        $foreignUnit = $this->inTenant($other, fn () => OrgUnit::create(['type' => 'department', 'name_ar' => 'x', 'name_en' => 'x']));
        $foreignEmployee = $this->employeeIn($other);

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'org-units'), [
            'type' => 'department', 'name_ar' => 'y', 'name_en' => 'y', 'parent_id' => $foreignUnit->id, 'manager_employee_id' => $foreignEmployee->id,
        ])->assertSessionHasErrors(['parent_id', 'manager_employee_id']);

        // Route binding with another factory's id.
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "org-units/{$foreignUnit->id}"))->assertNotFound();
        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "org-units/{$foreignUnit->id}"))->assertNotFound();
    }

    public function test_archive_restore_toggle_and_history(): void
    {
        $unit = $this->unit(['code' => 'ARC']);
        $child = $this->unit(['code' => 'KID', 'parent_id' => $unit->id]);

        // Blocked while it has sub-units.
        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "org-units/{$unit->id}"))->assertSessionHasErrors('general');
        $this->assertNull($unit->fresh()->deleted_at);

        $this->actingAs($this->owner)->delete($this->factoryUrl($this->tenant, "org-units/{$child->id}"))->assertRedirect();
        $this->assertNotNull(OrgUnit::withoutTenancy()->withTrashed()->find($child->id)->deleted_at);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'org-units?state=archived'))->assertSee('KID');

        $this->actingAs($this->owner)->patch($this->factoryUrl($this->tenant, "org-units/{$child->id}/restore"))->assertRedirect();
        $this->assertNull(OrgUnit::withoutTenancy()->find($child->id)->deleted_at);

        $this->actingAs($this->owner)->patch($this->factoryUrl($this->tenant, "org-units/{$unit->id}/toggle"));
        $this->assertFalse($unit->fresh()->is_active);

        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "org-units/{$unit->id}"))->assertOk()->assertSee('تعديل وحدة تنظيمية');
    }

    public function test_facility_hierarchy_goes_from_broad_to_narrow(): void
    {
        $line = $this->inTenant($this->tenant, fn () => FacilityNode::create(['type' => 'production_line', 'name_ar' => 'خط', 'name_en' => 'Line']));

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'facilities'), [
            'type' => 'site', 'name_ar' => 'موقع', 'name_en' => 'Site', 'parent_id' => $line->id,
        ])->assertSessionHasErrors('type');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'facilities'), [
            'type' => 'work_center', 'name_ar' => 'مركز', 'name_en' => 'WC', 'code' => 'WC1', 'parent_id' => $line->id, 'capacity' => 120, 'capacity_unit' => 'pcs/h',
        ])->assertRedirect();

        $wc = $this->inTenant($this->tenant, fn () => FacilityNode::where('code', 'WC1')->firstOrFail());
        $this->assertSame($line->id, $wc->parent_id);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, 'facilities'))->assertOk()->assertSee('data-test="facility-row"', false);
    }

    public function test_organization_permissions(): void
    {
        $viewer = $this->memberWith($this->tenant, ['organization.view']);
        $unit = $this->unit();

        $this->actingAs($viewer)->get($this->factoryUrl($this->tenant, 'org-units'))->assertOk();
        $this->actingAs($viewer)->get($this->factoryUrl($this->tenant, 'org-units/create'))->assertForbidden();
        $this->actingAs($viewer)->put($this->factoryUrl($this->tenant, "org-units/{$unit->id}"), ['type' => 'unit', 'name_ar' => 'x', 'name_en' => 'x'])->assertForbidden();

        $nobody = $this->memberWith($this->tenant, ['dashboard.view']);
        $this->actingAs($nobody)->get($this->factoryUrl($this->tenant, 'org-units'))->assertForbidden();
        $this->actingAs($nobody)->get($this->factoryUrl($this->tenant, 'facilities'))->assertForbidden();
    }

    public function test_technical_document_with_private_attachment(): void
    {
        Storage::fake('local');

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, 'technical-documents'), [
            'doc_type' => 'sop', 'title' => 'CIP procedure', 'code' => 'SOP-1', 'version' => '1.0', 'status' => 'active', 'body' => 'Step 1',
        ])->assertRedirect();
        $doc = $this->inTenant($this->tenant, fn () => TechnicalDocument::where('code', 'SOP-1')->firstOrFail());

        $this->actingAs($this->owner)->post($this->factoryUrl($this->tenant, "technical-documents/{$doc->id}/attachments"), [
            'file' => UploadedFile::fake()->createWithContent('procedure.pdf', "%PDF-1.4\n%demo\n"),
        ])->assertSessionHasNoErrors();

        $attachment = Attachment::withoutTenancy()->firstOrFail();
        $this->assertStringStartsWith('tenants/'.$this->tenant->id.'/', $attachment->path);
        $this->actingAs($this->owner)->get($this->factoryUrl($this->tenant, "attachments/{$attachment->id}"))->assertOk()->assertDownload('procedure.pdf');

        $noTech = $this->memberWith($this->tenant, ['dashboard.view']);
        $this->actingAs($noTech)->get($this->factoryUrl($this->tenant, "attachments/{$attachment->id}"))->assertNotFound();
    }
}
