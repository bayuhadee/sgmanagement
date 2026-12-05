<?php

namespace Tests\Feature;

use App\Filament\Pages\ApprovalSettings;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\DailySales\Pages\ManageDailySales;
use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Filament\Resources\GoogleReviewSnapshots\Pages\ManageGoogleReviewSnapshots;
use App\Filament\Resources\OperationalProblems\Pages\CreateOperationalProblem;
use App\Filament\Resources\OperationalProblems\Pages\ViewOperationalProblem;
use App\Filament\Resources\PurchaseRequisitions\Pages\CreatePurchaseRequisition;
use App\Filament\Resources\PurchaseRequisitions\Pages\EditPurchaseRequisition;
use App\Filament\Resources\PurchaseRequisitions\Pages\ListPurchaseRequisitions;
use App\Filament\Resources\PurchaseRequisitions\Pages\ViewPurchaseRequisition;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\WorkOrders\Pages\CreateWorkOrder;
use App\Filament\Resources\WorkOrders\Pages\EditWorkOrder;
use App\Filament\Resources\WorkOrders\Pages\ListWorkOrders;
use App\Filament\Resources\WorkOrders\Pages\ViewWorkOrder;
use App\Models\Branch;
use App\Models\DailySale;
use App\Models\Department;
use App\Models\GoogleReviewSnapshot;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $manager;

    private User $operator;

    private User $otherOperator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('app'));
        $this->seed(DatabaseSeeder::class);
        $sgw = Branch::where('code', 'SGW')->first();
        $ngr = Branch::where('code', 'NGR')->first();
        $ksk = Branch::where('code', 'KSK')->first();

        $this->owner = User::where('username', 'owner')->first();
        $this->manager = User::create(['name' => 'Rina', 'username' => 'rina', 'role' => 'manager', 'password' => 'password123']);
        $this->manager->branches()->sync([$sgw->id, $ngr->id]);
        $this->operator = User::create(['name' => 'Andi', 'username' => 'andi', 'role' => 'operator', 'password' => 'password123']);
        $this->operator->branches()->sync([$sgw->id]);
        $this->otherOperator = User::create(['name' => 'Made', 'username' => 'made', 'role' => 'operator', 'password' => 'password123']);
        $this->otherOperator->branches()->sync([$ksk->id]);
    }

    /** @param  array<string, mixed>  $extra */
    private function createWo(int $estimate, array $extra = []): WorkOrder
    {
        $this->actingAs($this->operator);
        Livewire::test(CreateWorkOrder::class)
            ->fillForm($extra + [
                'date' => today()->toDateString(), 'department' => 'BAR', 'type' => 'perbaikan',
                'description' => 'Mesin es rusak', 'estimated_cost' => $estimate,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        return WorkOrder::latest('id')->first();
    }

    private function as(User $user): static
    {
        // Sesi baru per user agar AuthenticateSession tidak menganggap hash password berubah.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->actingAs($user->fresh());

        return $this;
    }

    public function test_login_with_username_and_inactive_user_blocked(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['username' => 'andi', 'password' => 'password123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($this->operator);
        auth()->logout();

        $this->operator->update(['is_active' => false]);
        Livewire::test(Login::class)
            ->fillForm(['username' => 'andi', 'password' => 'password123'])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);
        $this->assertGuest();
    }

    public function test_wo_number_format_and_sequence(): void
    {
        $a = $this->createWo(100000);
        $b = $this->createWo(100000);
        $prefix = 'WO/SGW/BAR/'.today()->format('Y/m').'/';
        $this->assertSame($prefix.'0001', $a->number);
        $this->assertSame($prefix.'0002', $b->number);
    }

    public function test_photo_is_resized_to_800px_jpeg(): void
    {
        $this->actingAs($this->operator);
        Livewire::test(CreateWorkOrder::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'BAR', 'type' => 'perbaikan',
                'description' => 'Mesin es rusak', 'estimated_cost' => 100000,
                'photos' => [UploadedFile::fake()->image('a.png', 1600, 1200)]])
            ->call('create')
            ->assertHasNoFormErrors();

        $wo = WorkOrder::latest('id')->first();
        $this->assertSame(1, $wo->attachments()->count());
        $path = $wo->attachments()->first()->path;
        $this->assertStringEndsWith('.jpg', $path);
        [$width] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(800, $width);
    }

    public function test_wo_below_threshold_skips_owner_then_done_locks_and_owner_unlocks(): void
    {
        $wo = $this->createWo(350000);

        $this->as($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->assertActionHidden('ownerApprove')
            ->callAction('managerApprove', ['note' => null])
            ->assertHasNoActionErrors();
        $wo->refresh();
        $this->assertSame('not_required', $wo->owner_status->value);
        $this->assertTrue($wo->isApprovalComplete());

        $this->as($this->operator);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->callAction('progress', ['status' => 'done'])
            ->assertHasNoActionErrors();
        $this->get('/wo/'.$wo->id.'/edit')->assertForbidden();

        $this->as($this->owner);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('unlock');
        $this->as($this->operator)->get('/wo/'.$wo->id.'/edit')->assertOk();
    }

    public function test_actual_cost_after_approval_does_not_reset_but_core_change_does(): void
    {
        $wo = $this->createWo(2750000);
        $this->as($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('managerApprove', ['note' => null]);
        $this->assertSame('waiting', $wo->fresh()->owner_status->value);
        $this->as($this->owner);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('ownerApprove', ['note' => null]);
        $this->assertTrue($wo->fresh()->isApprovalComplete());

        $this->as($this->operator);
        Livewire::test(EditWorkOrder::class, ['record' => $wo->id])
            ->fillForm(['actual_cost' => 2600000])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue($wo->fresh()->isApprovalComplete(), 'harga aktual tidak boleh mereset approval');
        $this->assertSame(2600000, $wo->fresh()->actual_cost);

        Livewire::test(EditWorkOrder::class, ['record' => $wo->id])
            ->fillForm(['description' => 'Deskripsi diubah'])
            ->call('save')
            ->assertHasNoFormErrors();
        $wo->refresh();
        $this->assertSame('waiting', $wo->manager_status->value);
        $this->assertSame('waiting', $wo->owner_status->value);
    }

    public function test_reject_requires_note_and_edit_resets(): void
    {
        $wo = $this->createWo(900000);
        $this->as($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->callAction('managerReject', ['note' => ''])
            ->assertHasActionErrors(['note' => 'required']);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->callAction('managerReject', ['note' => 'Minta penawaran'])
            ->assertHasNoActionErrors();
        $this->assertSame('reject', $wo->fresh()->manager_status->value);

        $this->as($this->operator);
        Livewire::test(EditWorkOrder::class, ['record' => $wo->id])
            ->fillForm(['estimated_cost' => 800000])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('waiting', $wo->fresh()->manager_status->value);
    }

    public function test_branch_access_is_enforced(): void
    {
        $wo = $this->createWo(100000);
        $this->as($this->otherOperator)->get('/wo/'.$wo->id)->assertNotFound();
        $this->as($this->manager)->get('/wo/'.$wo->id)->assertOk();
        $this->as($this->owner)->get('/wo/create')->assertForbidden();
        $this->as($this->owner)->get('/pr/create')->assertForbidden();
        $this->as($this->operator)->get('/pengaturan/users')->assertForbidden();
        $this->as($this->operator)->get('/pengaturan/approval')->assertForbidden();
        $this->as($this->otherOperator)->get('/cetak/wo/'.$wo->id)->assertForbidden();
    }

    public function test_cancel_rules(): void
    {
        $wo = $this->createWo(100000);
        $this->as($this->operator);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->callAction('cancel', ['cancel_reason' => ''])
            ->assertHasActionErrors(['cancel_reason' => 'required']);

        $this->as($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('managerApprove', ['note' => null]);

        $this->as($this->operator);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->assertActionHidden('cancel');

        $this->as($this->owner);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])
            ->callAction('cancel', ['cancel_reason' => 'Dobel'])
            ->assertHasNoActionErrors();
        $this->assertTrue($wo->fresh()->isCancelled());
    }

    public function test_pr_items_totals_and_purchase_status(): void
    {
        $this->actingAs($this->operator);
        Livewire::test(CreatePurchaseRequisition::class)
            ->fillForm([
                'date' => today()->toDateString(), 'department' => 'KIT',
                'items' => [
                    ['item' => 'Pisau', 'qty' => 2, 'unit' => 'pcs', 'estimated_cost' => 300000, 'actual_cost' => null],
                    ['item' => 'Talenan', 'qty' => 3, 'unit' => 'pcs', 'estimated_cost' => 150000, 'actual_cost' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $pr = PurchaseRequisition::latest('id')->first();
        $this->assertSame(450000, $pr->total_estimated);
        $this->assertCount(2, $pr->items);

        $this->as($this->manager);
        Livewire::test(ViewPurchaseRequisition::class, ['record' => $pr->id])->callAction('managerApprove', ['note' => null]);
        $pr->refresh();
        $this->assertSame('not_required', $pr->owner_status->value);
        $this->assertSame('belum_dibeli', $pr->purchase_status->value);

        $this->as($this->operator);
        Livewire::test(ViewPurchaseRequisition::class, ['record' => $pr->id])->callAction('progress', ['status' => 'diterima']);
        $this->assertTrue($pr->fresh()->isFinalLocked());
    }

    public function test_op_flow_and_owner_visibility(): void
    {
        $this->actingAs($this->operator);
        Livewire::test(CreateOperationalProblem::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'KIT', 'title' => 'Gas habis', 'description' => 'Tabung habis lebih cepat'])
            ->call('create')
            ->assertHasNoFormErrors();
        $op = OperationalProblem::latest('id')->first();

        $this->as($this->owner)->get('/op/'.$op->id)->assertNotFound();

        $this->as($this->manager);
        Livewire::test(ViewOperationalProblem::class, ['record' => $op->id])
            ->callAction('opApprove', ['urgency' => null, 'note' => null])
            ->assertHasActionErrors(['urgency' => 'required']);
        Livewire::test(ViewOperationalProblem::class, ['record' => $op->id])
            ->callAction('opApprove', ['urgency' => 'high', 'note' => null])
            ->assertHasNoActionErrors();
        $this->as($this->operator)->get('/op/'.$op->id.'/edit')->assertForbidden();

        $this->as($this->owner)->get('/op')->assertOk()->assertSee('Gas habis');
        Livewire::test(ViewOperationalProblem::class, ['record' => $op->id])->callAction('followUp', ['note' => null]);
        $this->assertSame('follow_up', $op->fresh()->owner_status->value);
    }

    public function test_manager_op_is_auto_approved(): void
    {
        $this->actingAs($this->manager);
        Livewire::test(CreateOperationalProblem::class)
            ->fillForm(['date' => today()->toDateString(), 'branch_id' => $this->operator->primaryBranch()->id, 'department' => 'KIT',
                'urgency' => 'medium', 'title' => 'AC mati', 'description' => 'AC dapur mati'])
            ->call('create')
            ->assertHasNoFormErrors();
        $op = OperationalProblem::latest('id')->first();
        $this->assertSame('approve', $op->manager_status->value);
        $this->assertSame('waiting', $op->owner_status->value);
    }

    public function test_sales_rules(): void
    {
        $this->actingAs($this->operator);
        Livewire::test(ManageDailySales::class)
            ->callAction('create', ['date' => today()->addDay()->toDateString(), 'total_sales' => 1000])
            ->assertHasActionErrors(['date']);
        Livewire::test(ManageDailySales::class)
            ->callAction('create', ['date' => today()->toDateString(), 'total_sales' => 12500000])
            ->assertHasNoActionErrors();
        Livewire::test(ManageDailySales::class)
            ->callAction('create', ['date' => today()->toDateString(), 'total_sales' => 1000])
            ->assertHasActionErrors(['date']);

        $old = DailySale::create(['branch_id' => $this->operator->primaryBranch()->id, 'date' => today()->subDays(10),
            'total_sales' => 1000000, 'created_by' => $this->operator->id]);
        $period = ['from' => today()->subDays(20)->toDateString(), 'until' => today()->toDateString()];
        Livewire::test(ManageDailySales::class)
            ->filterTable('period', $period)
            ->assertActionHidden(TestAction::make(EditAction::class)->table($old));

        $this->as($this->owner);
        Livewire::test(ManageDailySales::class)
            ->filterTable('period', $period)
            ->callAction(TestAction::make('unlock')->table($old));

        $this->as($this->operator);
        Livewire::test(ManageDailySales::class)
            ->filterTable('period', $period)
            ->callAction(TestAction::make(EditAction::class)->table($old), ['total_sales' => 2000000, 'note' => null])
            ->assertHasNoActionErrors();
        $this->assertSame(2000000, $old->fresh()->total_sales);
    }

    public function test_google_review_refresh_button_syncs_today(): void
    {
        config(['services.google_places.key' => 'test-key']);
        Http::fake(['places.googleapis.com/*' => Http::response(['rating' => 4.6, 'userRatingCount' => 120])]);
        $sgw = Branch::where('code', 'SGW')->first();
        $sgw->update(['google_place_id' => 'place-sgw']);
        GoogleReviewSnapshot::create(['branch_id' => $sgw->id, 'date' => today()->subDay(), 'rating' => 4.5, 'total_reviews' => 115, 'new_reviews' => 0]);

        $this->actingAs($this->operator);
        Livewire::test(ManageGoogleReviewSnapshots::class)->assertActionHidden('refresh');

        $this->actingAs($this->owner);
        Livewire::test(ManageGoogleReviewSnapshots::class)->callAction('refresh')->assertNotified('Data Google review diperbarui')
            ->assertCanSeeTableRecords(GoogleReviewSnapshot::whereDate('date', today())->get());

        $today = GoogleReviewSnapshot::where('branch_id', $sgw->id)->whereDate('date', today())->first();
        $this->assertSame(120, $today->total_reviews);
        $this->assertSame(5, $today->new_reviews);
    }

    public function test_owner_manages_users_and_thresholds(): void
    {
        $this->actingAs($this->owner);
        $sgw = Branch::where('code', 'SGW')->first();
        $ngr = Branch::where('code', 'NGR')->first();
        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Budi', 'username' => 'budi', 'role' => 'operator',
                'branches' => [$sgw->id, $ngr->id], 'password' => 'password123', 'is_active' => true])
            ->assertHasActionErrors(['branches']);
        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Budi', 'username' => 'budi', 'role' => 'operator',
                'branches' => [$sgw->id], 'password' => 'password123', 'is_active' => true])
            ->assertHasNoActionErrors();
        $this->assertSame(['SGW'], User::where('username', 'budi')->first()->branches->pluck('code')->all());

        // Owner baru tidak perlu cabang dan langsung bisa membuka menu Pengaturan.
        Livewire::test(ManageUsers::class)
            ->callAction('create', ['name' => 'Sari', 'username' => 'sari', 'role' => 'owner',
                'password' => 'password123', 'is_active' => true])
            ->assertHasNoActionErrors();
        $sari = User::where('username', 'sari')->first();
        $this->assertTrue($sari->isOwner());
        $this->assertSame([], $sari->branches->pluck('code')->all());
        $this->as($sari)->get('/pengaturan/users')->assertOk();

        // Owner tidak bisa mengubah role / status akunnya sendiri, tapi bisa untuk owner lain.
        $this->actingAs($this->owner);
        Livewire::test(ManageUsers::class)
            ->mountAction(TestAction::make(EditAction::class)->table($this->owner))
            ->assertActionDataSet(['name' => $this->owner->name])
            ->assertFormFieldHidden('role')
            ->assertFormFieldHidden('is_active');
        Livewire::test(ManageUsers::class)
            ->mountAction(TestAction::make(EditAction::class)->table($sari))
            ->assertFormFieldVisible('role')
            ->assertFormFieldVisible('is_active');

        Livewire::test(ApprovalSettings::class)
            ->fillForm(['wo' => 750000, 'pr' => 1000000])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(750000, Setting::threshold(Setting::WO_THRESHOLD));
        $this->assertSame(1000000, Setting::threshold(Setting::PR_THRESHOLD));
    }

    public function test_owner_manages_departments_per_branch(): void
    {
        $sgw = Branch::where('code', 'SGW')->first();
        $ksk = Branch::where('code', 'KSK')->first();
        $this->as($this->operator)->get('/pengaturan/departemen')->assertForbidden();

        $this->as($this->owner);
        Livewire::test(ManageDepartments::class)
            ->callAction('create', ['branch_id' => $sgw->id, 'code' => 'pas', 'name' => 'Pastry', 'is_active' => true])
            ->assertHasNoActionErrors();
        Livewire::test(ManageDepartments::class)
            ->callAction('create', ['branch_id' => $sgw->id, 'code' => 'PAS', 'name' => 'Pastry 2', 'is_active' => true])
            ->assertHasActionErrors(['code' => 'unique']);
        Livewire::test(ManageDepartments::class)
            ->callAction('create', ['branch_id' => $ksk->id, 'code' => 'GDG', 'name' => 'Gudang', 'is_active' => true])
            ->assertHasNoActionErrors();

        // Operator SGW memakai departemen baru cabangnya; kode masuk ke nomor dokumen.
        $wo = $this->createWo(100000, ['department' => 'PAS']);
        $this->assertStringContainsString('WO/SGW/PAS/', $wo->number);
        $this->assertSame('Pastry', $wo->departmentName());

        // Departemen cabang lain tidak bisa dipakai.
        Livewire::test(CreateWorkOrder::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'GDG', 'type' => 'perbaikan',
                'description' => 'Rak rusak', 'estimated_cost' => 100000])
            ->call('create')
            ->assertHasFormErrors(['department']);

        // Departemen yang sudah dipakai: kode terkunci, tidak bisa dihapus, hanya dinonaktifkan.
        $pas = Department::where('branch_id', $sgw->id)->where('code', 'PAS')->first();
        $this->as($this->owner);
        Livewire::test(ManageDepartments::class)
            ->assertActionHidden(TestAction::make('delete')->table($pas))
            ->callAction(TestAction::make('edit')->table($pas), ['code' => 'XYZ', 'name' => 'Pastry & Cake', 'is_active' => false])
            ->assertHasNoActionErrors();
        $this->assertSame(['PAS', 'Pastry & Cake', false], [$pas->fresh()->code, $pas->fresh()->name, $pas->fresh()->is_active]);

        // Departemen nonaktif tidak bisa dipilih di dokumen baru, tapi dokumen lama tetap bisa diedit.
        $this->actingAs($this->operator);
        Livewire::test(CreateWorkOrder::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'PAS', 'type' => 'perbaikan',
                'description' => 'Oven mati', 'estimated_cost' => 100000])
            ->call('create')
            ->assertHasFormErrors(['department']);
        Livewire::test(EditWorkOrder::class, ['record' => $wo->id])
            ->fillForm(['description' => 'Mesin es rusak total'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('PAS', $wo->fresh()->department);

        // Departemen yang belum dipakai bisa dihapus.
        $gdg = Department::where('branch_id', $ksk->id)->where('code', 'GDG')->first();
        $this->as($this->owner);
        Livewire::test(ManageDepartments::class)->callAction(TestAction::make('delete')->table($gdg));
        $this->assertModelMissing($gdg);
    }

    public function test_manager_documents_are_auto_approved_by_manager(): void
    {
        $sgw = Branch::where('code', 'SGW')->first();
        $ksk = Branch::where('code', 'KSK')->first();
        $this->as($this->manager)->get('/wo/create')->assertOk();
        $this->as($this->manager)->get('/pr/create')->assertOk();

        // Di bawah batas: approve manager otomatis, owner "Tidak perlu", langsung siap dikerjakan.
        Livewire::test(CreateWorkOrder::class)
            ->fillForm(['date' => today()->toDateString(), 'branch_id' => $sgw->id, 'department' => 'BAR', 'type' => 'perbaikan',
                'description' => 'Ganti lampu bar', 'estimated_cost' => 100000])
            ->call('create')
            ->assertHasNoFormErrors();
        $small = WorkOrder::latest('id')->first();
        $this->assertSame([$sgw->id, 'approve', 'not_required', $this->manager->id],
            [$small->branch_id, $small->manager_status->value, $small->owner_status->value, $small->manager_by]);
        $this->assertTrue($small->isApprovalComplete());

        // Di atas batas: approve manager otomatis, menunggu owner, dan langsung terlihat owner.
        Livewire::test(CreatePurchaseRequisition::class)
            ->fillForm(['date' => today()->toDateString(), 'branch_id' => $sgw->id, 'department' => 'KIT',
                'items' => [['item' => 'Kulkas', 'qty' => 1, 'unit' => 'unit', 'estimated_cost' => 5000000, 'actual_cost' => null]]])
            ->call('create')
            ->assertHasNoFormErrors();
        $pr = PurchaseRequisition::latest('id')->first();
        $this->assertSame(['approve', 'waiting'], [$pr->manager_status->value, $pr->owner_status->value]);
        $this->as($this->owner)->get('/pr')->assertOk()->assertSee($pr->number);

        // Owner reject, manager pembuat mengedit: approval owner direset, approve manager terisi lagi otomatis.
        $this->actingAs($this->owner);
        Livewire::test(ViewPurchaseRequisition::class, ['record' => $pr->id])->callAction('ownerReject', ['note' => 'Cari yang lebih murah']);
        $this->actingAs($this->manager);
        Livewire::test(EditPurchaseRequisition::class, ['record' => $pr->id])
            ->fillForm(['items' => [['item' => 'Kulkas', 'qty' => 1, 'unit' => 'unit', 'estimated_cost' => 4000000, 'actual_cost' => null]]])
            ->call('save')
            ->assertHasNoFormErrors();
        $pr->refresh();
        $this->assertSame(['approve', 'waiting', $this->manager->id], [$pr->manager_status->value, $pr->owner_status->value, $pr->manager_by]);

        // Manager tidak bisa membuat dokumen untuk cabang yang tidak dipegangnya.
        Livewire::test(CreateWorkOrder::class)
            ->fillForm(['date' => today()->toDateString(), 'branch_id' => $ksk->id, 'department' => 'BAR', 'type' => 'perbaikan',
                'description' => 'Bukan cabang saya', 'estimated_cost' => 100000])
            ->call('create')
            ->assertHasFormErrors(['branch_id']);
        $this->assertSame(0, WorkOrder::where('branch_id', $ksk->id)->count());
    }

    public function test_owner_only_sees_documents_approved_by_manager(): void
    {
        $wo = $this->createWo(600000);
        Livewire::test(CreatePurchaseRequisition::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'KIT',
                'items' => [['item' => 'Pisau', 'qty' => 1, 'unit' => 'pcs', 'estimated_cost' => 700000, 'actual_cost' => null]]])
            ->call('create')
            ->assertHasNoFormErrors();
        $pr = PurchaseRequisition::latest('id')->first();

        // Belum di-approve manager: owner tidak melihatnya di list, detail, cetak maupun dashboard.
        $this->as($this->owner)->get('/wo')->assertOk()->assertDontSee($wo->number);
        $this->as($this->owner)->get('/pr')->assertOk()->assertDontSee($pr->number);
        $this->as($this->owner)->get('/')->assertOk()->assertDontSee($wo->number)->assertDontSee($pr->number);
        $this->as($this->owner)->get('/wo/'.$wo->id)->assertNotFound();
        $this->as($this->owner)->get('/pr/'.$pr->id)->assertNotFound();
        $this->as($this->owner)->get('/cetak/wo/'.$wo->id)->assertForbidden();
        $this->as($this->owner)->get('/cetak/pr/'.$pr->id)->assertForbidden();

        // Di-reject manager: tetap tidak terlihat owner.
        $this->actingAs($this->manager);
        Livewire::test(ViewPurchaseRequisition::class, ['record' => $pr->id])->callAction('managerReject', ['note' => 'Harga terlalu mahal']);
        $this->as($this->owner)->get('/pr')->assertOk()->assertDontSee($pr->number);

        // Setelah di-approve manager: muncul untuk owner.
        $this->actingAs($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('managerApprove', ['note' => null]);
        $this->as($this->owner)->get('/wo')->assertOk()->assertSee($wo->number);
        $this->as($this->owner)->get('/wo/'.$wo->id)->assertOk();
        $this->as($this->owner)->get('/cetak/wo/'.$wo->id)->assertOk();

        // Diedit operator sehingga approval direset: hilang lagi dari owner sampai manager approve ulang.
        $this->actingAs($this->operator);
        Livewire::test(EditWorkOrder::class, ['record' => $wo->id])
            ->fillForm(['description' => 'Mesin es rusak, kompresor mati'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->as($this->owner)->get('/wo')->assertOk()->assertDontSee($wo->number);
    }

    public function test_all_pages_render_for_every_role(): void
    {
        $wo = $this->createWo(600000);
        $this->actingAs($this->operator);
        Livewire::test(CreatePurchaseRequisition::class)
            ->fillForm(['date' => today()->toDateString(), 'department' => 'KIT',
                'items' => [['item' => 'Pisau', 'qty' => 1, 'unit' => 'pcs', 'estimated_cost' => 700000, 'actual_cost' => null]]])
            ->call('create');
        $pr = PurchaseRequisition::first();
        $this->actingAs($this->manager);
        Livewire::test(ViewWorkOrder::class, ['record' => $wo->id])->callAction('managerApprove', ['note' => null]);
        Livewire::test(ViewPurchaseRequisition::class, ['record' => $pr->id])->callAction('managerApprove', ['note' => null]);
        Livewire::test(CreateOperationalProblem::class)
            ->fillForm(['date' => today()->toDateString(), 'branch_id' => $wo->branch_id, 'department' => 'KIT',
                'urgency' => 'medium', 'title' => 'AC mati', 'description' => 'AC dapur mati'])
            ->call('create');
        $op = OperationalProblem::first();

        $common = ['/', '/wo', '/wo/'.$wo->id, '/cetak/wo/'.$wo->id, '/pr', '/pr/'.$pr->id, '/cetak/pr/'.$pr->id,
            '/op', '/op/'.$op->id, '/cetak/op/'.$op->id, '/penjualan', '/google-review'];
        foreach ([$this->operator, $this->manager, $this->owner] as $user) {
            foreach ($common as $url) {
                $this->as($user)->get($url)->assertOk();
            }
        }
        foreach (['/wo/create', '/wo/'.$wo->id.'/edit', '/pr/create', '/pr/'.$pr->id.'/edit', '/op/create'] as $url) {
            $this->as($this->operator)->get($url)->assertOk();
        }
        foreach (['/pengaturan/users', '/pengaturan/cabang', '/pengaturan/departemen', '/pengaturan/approval', '/pengaturan/log'] as $url) {
            $this->as($this->owner)->get($url)->assertOk();
        }

        $this->as($this->owner);
        Livewire::test(ListWorkOrders::class)->callAction('export')->assertFileDownloaded();
        Livewire::test(ListPurchaseRequisitions::class)->callAction('export')->assertFileDownloaded();
        Livewire::test(ManageDailySales::class)->callAction('export')->assertFileDownloaded();
    }
}
