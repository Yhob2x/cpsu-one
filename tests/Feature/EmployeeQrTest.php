<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_qr_holds_the_employee_id_padded_to_four_digits()
    {
        $user = $this->employee();
        $user->update(['hris_employee_id' => 463, 'name' => 'GMAR PALMA']);
        $user->employeeProfile()->updateOrCreate([], ['employee_number' => 'E-1', 'office' => 'Office Staff']);

        $this->actingAs($user)->getJson('/my/qr')->assertOk()
            ->assertJsonPath('employee_id', 'EMP0463')
            ->assertJsonPath('name', 'GMAR PALMA')
            ->assertJsonPath('position', 'Office Staff')
            ->assertJson(fn ($json) => $json->where('svg', fn ($svg) => str_starts_with((string) $svg, '<svg'))->etc());

        $user->update(['hris_employee_id' => 12345]);
        $this->getJson('/my/qr')->assertJsonPath('employee_id', 'EMP12345');
    }

    public function test_an_account_without_an_hris_record_has_no_qr()
    {
        $this->actingAs($this->employee())->getJson('/my/qr')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_guests_get_no_qr()
    {
        $this->getJson('/my/qr')->assertUnauthorized();
    }
}
