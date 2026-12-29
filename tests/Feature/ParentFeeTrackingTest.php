<?php

namespace Tests\Feature;

use App\Models\ParentChildLink;
use App\Models\ParentModel;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentFeeTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function setupParent(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        $children = Student::whereIn('student_id', ['STU-2024-001', 'STU-2024-002', 'STU-2024-003'])->get()->keyBy('student_id');

        foreach ($children as $child) {
            ParentChildLink::updateOrCreate(
                ['parent_id' => $parent->id, 'student_id' => $child->id],
                ['status' => 'approved', 'requested_at' => now(), 'approved_at' => now(), 'verified_at' => now()]
            );
        }

        return [$parent, $children];
    }

    public function test_parent_can_view_all_children_and_filter_one_child(): void
    {
        [$parent, $children] = $this->setupParent();
        $this->recordFee(['student_id' => $children['STU-2024-001']->id, 'transaction_id' => 'PFT-001', 'reference_number' => 'PFT-001', 'type' => 'tuition', 'amount' => 1000, 'paid_amount' => 1000, 'balance' => 0, 'status' => 'paid']);
        $this->recordFee(['student_id' => $children['STU-2024-002']->id, 'transaction_id' => 'PFT-002', 'reference_number' => 'PFT-002', 'type' => 'tuition', 'amount' => 2000, 'paid_amount' => 500, 'balance' => 1500, 'status' => 'partial']);

        $this->actingAs($parent->user)->get(route('parent.fee-tracking'))
            ->assertOk()->assertSee('PFT-001')->assertSee('PFT-002')->assertSee('STU-2024-001')->assertSee('STU-2024-002');
        $this->actingAs($parent->user)->get(route('parent.fee-tracking', ['student_id' => $children['STU-2024-002']->id]))
            ->assertOk()->assertSee('PFT-002')->assertDontSee('PFT-001')->assertSee('₦2,000.00')->assertSee('₦1,500.00');
    }

    public function test_parent_totals_use_all_pages_and_unauthorized_child_is_denied(): void
    {
        [$parent, $children] = $this->setupParent();
        for ($index = 1; $index <= 25; $index++) {
            $this->recordFee(['student_id' => $children['STU-2024-001']->id, 'transaction_id' => 'PFT-PAGE-' . $index, 'reference_number' => 'PFT-PAGE-' . $index, 'type' => 'tuition', 'amount' => 100, 'paid_amount' => 50, 'balance' => 50, 'status' => 'partial']);
        }

        $response = $this->actingAs($parent->user)->get(route('parent.fee-tracking'));
        $response->assertOk()->assertSee('₦2,500.00')->assertSee('₦1,250.00');

        $unapproved = Student::whereNotIn('id', $children->pluck('id'))->where('university_id', $parent->user->university_id)->firstOrFail();
        $this->actingAs($parent->user)->get(route('parent.fee-tracking', ['student_id' => $unapproved->id]))->assertForbidden();
    }

    public function test_empty_parent_and_child_states_are_safe(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $parent = ParentModel::whereHas('user', fn ($query) => $query->where('email', 'parent@edusync.com'))->firstOrFail();
        ParentChildLink::where('parent_id', $parent->id)->delete();

        $this->actingAs($parent->user)->get(route('parent.fee-tracking'))->assertOk()->assertSee('No approved children are linked to this account.');
    }
}
