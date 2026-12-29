<?php

namespace Tests\Feature;

use App\Models\Modality;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolCalendarService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EasyBaseMySqlTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_pages_and_auth_protection(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->getJson('/dashboard/data')->assertStatus(401);
    }

    public function test_public_contact_request_persists_to_mysql(): void
    {
        $response = $this->postJson('/contacto', [
            'name' => 'Test Director',
            'school' => 'Academy Test',
            'email' => 'director@academytest.mx',
            'phone' => '5511223344',
            'students' => '80-200',
            'message' => 'Queremos probar el control de colegiaturas.',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('contact_requests', [
            'email' => 'director@academytest.mx',
            'school_name' => 'Academy Test',
        ]);
    }

    public function test_cip_2027_calendar_rules_for_vacations_and_official_holidays(): void
    {
        $service = app(SchoolCalendarService::class);

        // Entering 2027-01-04 (Cal 1): 4 weeks later is 2027-02-01 (Official Suspension -> moves to 2027-02-02)
        $febCycle = $service->computeCycleDates('2027-01-04', 1);
        $this->assertSame(1, $febCycle['calendar_number']);
        $this->assertSame('2027-01-04', $febCycle['period_start']);
        $this->assertSame('2027-02-02', $febCycle['due_date']);
        $this->assertTrue($febCycle['adjusted_for_official_holiday']);

        // Entering 2027-03-08 (Cal 2): crosses Mar 22-27 vacation, so 4 active weeks later is 2027-04-12
        $easterCycle = $service->computeCycleDates('2027-03-08', 1);
        $this->assertSame(2, $easterCycle['calendar_number']);
        $this->assertSame('2027-04-12', $easterCycle['due_date']);
        $this->assertTrue($easterCycle['skipped_vacation']);
    }

    public function test_director_can_manage_modalities_students_and_4_concept_charges(): void
    {
        $this->post('/login', [
            'email' => 'caleb9pp@gmail.com',
            'password' => 'Admin1234!',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertStatus(200);

        $matrizActiveCount = Student::withoutGlobalScopes()
            ->where('sucursal_id', User::where('email', 'caleb9pp@gmail.com')->value('sucursal_id'))
            ->where('status', 'Activo')
            ->count();

        $dataRes = $this->getJson('/dashboard/data?period=ALL')->assertStatus(200);
        $dataRes->assertJsonCount($matrizActiveCount, 'students');
        $dataRes->assertJsonCount(4, 'calendars');
        $dataRes->assertJsonMissingPath('contactRequests');

        // Create student directly typing a NEW modalityName (auto-saved into modalities)
        $createRes = $this->postJson('/dashboard/students', [
            'studentCode' => 'ALU-990',
            'name' => 'Lucas Morales',
            'birthDate' => '2008-05-14',
            'email' => 'lucas.morales.test@correo.mx',
            'phone' => '5599887766',
            'guardian' => 'María Morales',
            'sublevel' => 'B4',
            'modalityName' => 'Híbrido Express',
            'startDate' => '2027-01-04',
            'calendarNumber' => 1,
            'pagoBase' => 1400,
            'pagoHub' => 250,
            'pagoMaterial' => 350,
            'pagoInscripcion' => 500,
            'paymentStatus' => 'Pendiente',
            'notes' => 'Examen de colocación en B4.',
        ])->assertStatus(201);

        $studentId = $createRes->json('student_id');
        $this->assertDatabaseHas('modalities', ['name' => 'Híbrido Express']);
        $modalityId = Modality::withoutGlobalScopes()->where('name', 'Híbrido Express')->value('id');

        $this->assertDatabaseHas('students', [
            'id' => $studentId,
            'student_code' => 'ALU-990',
            'birth_date' => '2008-05-14',
            'modality_id' => $modalityId,
        ]);

        // Verify monto_total with HUB as discount = 1400 + 350 + 500 - 250 = 2000 and due_date shifted to 2027-02-02
        $this->assertDatabaseHas('tuition_payments', [
            'student_id' => $studentId,
            'cycle_number' => 1,
            'pago_base' => 1400.00,
            'pago_hub' => 250.00,
            'pago_material' => 350.00,
            'pago_inscripcion' => 500.00,
            'monto_total' => 2000.00,
            'due_date' => '2027-02-02',
            'status' => 'Pendiente',
        ]);

        // Reject when HUB discount exceeds gross total
        $this->postJson("/dashboard/students/{$studentId}/charges", [
            'isRenewal' => true,
            'pagoBase' => 100,
            'pagoHub' => 500,
            'status' => 'Pendiente',
        ])->assertStatus(422);

        // Liquidate payment (full payment, no partial)
        $payRes = $this->postJson("/dashboard/students/{$studentId}/pay", [
            'method' => 'Transferencia',
            'paymentDate' => '2027-01-04',
        ])->assertStatus(200);

        $folio = $payRes->json('folio');
        $this->assertNotEmpty($folio);
        $this->assertDatabaseHas('tuition_payments', [
            'student_id' => $studentId,
            'status' => 'Pagado',
            'receipt_folio' => $folio,
        ]);

        // Generate 4-week renewal (Material & Inscripcion forced to 0; HUB subtracted: 1400 - 250 = 1150)
        $this->postJson("/dashboard/students/{$studentId}/charges", [
            'isRenewal' => true,
            'pagoBase' => 1400,
            'pagoHub' => 250,
            'pagoMaterial' => 999,
            'pagoInscripcion' => 999,
            'status' => 'Pendiente',
        ])->assertStatus(201);

        $this->assertDatabaseHas('tuition_payments', [
            'student_id' => $studentId,
            'cycle_number' => 2,
            'is_renewal' => 1,
            'pago_material' => 0.00,
            'pago_inscripcion' => 0.00,
            'monto_total' => 1150.00,
        ]);

        // Export CSVs
        $this->get('/dashboard/export/alumnos?period=ALL')->assertStatus(200);
        $this->get('/dashboard/export/pagos?period=ALL')->assertStatus(200);

        // Delete student then delete modality
        $this->deleteJson("/dashboard/students/{$studentId}")->assertStatus(200);
        $this->deleteJson("/dashboard/modalities/{$modalityId}")->assertStatus(200);
    }

    public function test_user_accounts_privileges_and_role_enforcement(): void
    {
        $director = User::where('email', 'caleb9pp@gmail.com')->firstOrFail();
        $coordRole = Role::where('slug', 'coordination')->firstOrFail();

        $this->actingAs($director)
            ->postJson('/dashboard/users', [
                'name' => 'Cuenta Prueba',
                'email' => 'prueba.acceso@easybase.edu',
                'password' => 'Prueba1234!',
                'roleId' => $coordRole->id,
                'status' => 'Activo',
            ])
            ->assertStatus(201);

        $newUser = User::where('email', 'prueba.acceso@easybase.edu')->firstOrFail();
        $sampleStudent = Student::firstOrFail();

        $this->actingAs($newUser)
            ->postJson("/dashboard/students/{$sampleStudent->id}/pay", [
                'method' => 'Efectivo',
                'paymentDate' => '2026-12-19',
            ])
            ->assertStatus(403);

        $this->actingAs($director)
            ->deleteJson("/dashboard/users/{$newUser->id}")
            ->assertStatus(200);
    }

    public function test_multitenant_superadmin_and_sucursal_isolation(): void
    {
        // Super admin logs in via same /login and redirects to /superadmin
        $this->post('/login', [
            'email' => 'superadmin@easybase.edu',
            'password' => 'Super1234!',
        ])->assertRedirect('/superadmin');

        $this->get('/superadmin')->assertStatus(200);
        $this->get('/dashboard')->assertRedirect('/superadmin');

        // Super admin creates a new branch with its own initial admin
        $this->post('/superadmin/sucursales', [
            'nombre' => 'Sucursal Norte Test',
            'receipt_prefix' => 'NTE-2026-',
            'telefono' => '5511002200',
            'email' => 'norte@easybase.edu',
            'admin_name' => 'Admin Norte',
            'admin_email' => 'admin.norte.test@easybase.edu',
            'admin_password' => 'Norte1234!',
        ])->assertRedirect('/superadmin');

        $this->assertDatabaseHas('sucursales', ['nombre' => 'Sucursal Norte Test']);
        $this->assertDatabaseHas('school_settings', ['school_name' => 'Sucursal Norte Test', 'receipt_prefix' => 'NTE-2026-']);

        // Logout and login as Admin Norte
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => 'admin.norte.test@easybase.edu',
            'password' => 'Norte1234!',
        ])->assertRedirect('/dashboard');

        // Admin Norte cannot access /superadmin
        $this->get('/superadmin')->assertRedirect('/dashboard');

        // Admin Norte sees ZERO students from Matriz (strict Global Scope isolation!)
        $norteData = $this->getJson('/dashboard/data?period=ALL')->assertStatus(200);
        $norteData->assertJsonCount(0, 'students');
        $norteData->assertJsonCount(0, 'modalities');

        // Admin Norte creates modality and student with SAME student_code 'ALU-101' as Matriz (allowed by composite unique!)
        $modRes = $this->postJson('/dashboard/modalities', [
            'name' => 'Presencial',
            'description' => 'Modalidad propia de Norte',
        ])->assertStatus(201);

        $norteStudentRes = $this->postJson('/dashboard/students', [
            'studentCode' => 'ALU-101',
            'name' => 'Alumno Exclusivo Norte',
            'email' => 'valeria.torres@correo.mx', // Same email as Matriz allowed in another sucursal
            'phone' => '5599001122',
            'sublevel' => 'B1',
            'modalityId' => $modRes->json('modality.id'),
            'startDate' => '2027-01-04',
            'pagoBase' => 1300,
            'pagoHub' => 200,
            'paymentStatus' => 'Pagado',
        ])->assertStatus(201);

        $norteStudentId = $norteStudentRes->json('student_id');
        $this->assertDatabaseHas('tuition_payments', [
            'student_id' => $norteStudentId,
            'receipt_folio' => 'NTE-2026-1001',
        ]);

        // Admin Norte CANNOT edit or delete a student from Matriz (returns 404 via Global Scope)
        $matrizStudent = Student::withoutGlobalScopes()->where('name', 'Valeria Torres')->firstOrFail();
        $this->deleteJson("/dashboard/students/{$matrizStudent->id}")->assertStatus(404);

        // Admin Norte only sees its own 1 student
        $this->getJson('/dashboard/data?period=ALL')->assertStatus(200)->assertJsonCount(1, 'students');
    }
}
