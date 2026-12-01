<?php

namespace Tests\Feature;

use App\Exports\MembershipsExport;
use App\Models\Club;
use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MembershipReportDobTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin'));

        return $user;
    }

    public function test_date_of_birth_sits_between_gender_and_type_on_screen_and_in_excel(): void
    {
        $club = Club::factory()->create(['name' => 'Dojo', 'province' => 'leinster']);
        $member = Member::factory()->for($club)->create([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'gender' => 'Female',
            'dob' => '2012-03-14',
            'adaptive' => 0,
        ]);
        Membership::factory()->create([
            'member_id' => $member->id,
            'membership_type' => 'Student Membership',
            'join_date' => '2026-06-01',
            'expiry_date' => '2027-06-01',
        ]);

        $this->actingAs($this->admin())
            ->post(route('report.membership.list'), [
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
            ])
            ->assertOk()
            ->assertSeeInOrder(['Gender', 'Date of Birth', 'Type'])
            ->assertSeeInOrder(['Female', '2012-03-14', 'Student Membership']);

        $export = new MembershipsExport('2026-01-01', '2026-12-31');
        $headings = $export->headings();
        $gender = array_search('Gender', $headings, true);

        $this->assertSame('Date of Birth', $headings[$gender + 1]);
        $this->assertSame('Type', $headings[$gender + 2]);

        $row = $export->query()->get()->map(fn ($membership) => $export->map($membership))->first();

        $this->assertSame('Female', $row[$gender]);
        $this->assertSame('2012-03-14', $row[$gender + 1]);
        $this->assertSame('Student Membership', $row[$gender + 2]);
    }
}
