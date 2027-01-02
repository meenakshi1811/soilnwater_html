<?php

namespace Tests\Feature;

use App\Mail\StudyMaterialSaleMail;
use App\Models\Educator;
use App\Models\Employee;
use App\Models\ListingPaymentSubmission;
use App\Models\StudyMaterial;
use App\Models\TeacherEarning;
use App\Models\TeacherPayout;
use App\Models\User;
use App\Services\ListingPaymentReviewService;
use App\Services\TeacherPayoutService;
use App\Support\EducatorFileUploader;
use App\Support\ModulePermissions;
use App\Support\StudyMaterialPaidFiles;
use App\Support\StudyMaterialPreview;
use App\Support\Watermark\WatermarkPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaidStudyMaterialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        // (uploads go to the real public folder)
        foreach (StudyMaterial::query()->get() as $material) {
            foreach ([$material->file_path, $material->preview_file_path, $material->contentFilePath('solution')] as $path) {
                EducatorFileUploader::deleteIfExists($path);
            }
        }
        foreach (ListingPaymentSubmission::query()->pluck('screenshot_path') as $path) {
            if (str_starts_with((string) $path, 'uploads/listing-payments/')) {
                @unlink(public_path($path));
            }
        }
        parent::tearDown();
    }

    private function user(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true, 'phone_verified_at' => now(), 'email_verified_at' => now()])->save();

        return $user;
    }

    private function teacher(string $name = 'Asha'): Educator
    {
        return Educator::query()->create([
            'user_id' => $this->user('teacher')->id, 'type' => 'teacher', 'display_name' => $name, 'slug' => strtolower($name), 'status' => 'approved',
        ]);
    }

    private function pdf(int $pages): string
    {
        $pdf = new WatermarkPdf;
        $pdf->SetCompression(false);
        for ($page = 1; $page <= $pages; $page++) {
            $pdf->AddPage();
            $pdf->SetFont('Helvetica', '', 20);
            $pdf->Text(20, 40, 'SECRET-PAGE-'.$page);
        }

        return $pdf->Output('S');
    }

    /** @param array<string, mixed> $with */
    private function upload(Educator $teacher, array $with = []): StudyMaterial
    {
        $this->actingAs($teacher->user)->postJson(route('educator.materials.store'), $with + [
            'title' => 'Motion', 'material_type' => 'notes', 'terms_accepted' => '1', 'meta' => ['content_mode' => 'upload'],
            'file' => UploadedFile::fake()->createWithContent('motion.pdf', $this->pdf(5)),
            'is_paid' => '1', 'price' => '100', 'preview_pages' => '2',
        ])->assertOk();

        $material = StudyMaterial::query()->latest('id')->firstOrFail();
        $material->forceFill(['status' => 'approved'])->save();

        return $material;
    }

    private function sell(StudyMaterial $material, ?User $buyer = null): ListingPaymentSubmission
    {
        $submission = ListingPaymentSubmission::query()->create([
            'user_id' => ($buyer ?? $this->user())->id, 'listing_type' => 'study_material', 'listing_id' => $material->id,
            'amount' => $material->price, 'screenshot_path' => 'x.png', 'status' => 'pending', 'submitted_at' => now(),
        ]);
        ListingPaymentReviewService::approve($submission, $this->user('admin'));

        return $submission;
    }

    /** All the text drawn in a PDF, with its streams unpacked */
    private function pdfText(string $path): string
    {
        $raw = (string) file_get_contents($path);
        preg_match_all('~stream\r?\n(.*?)\r?\nendstream~s', $raw, $streams);

        return $raw.implode('', array_map(fn ($stream) => (string) @gzuncompress($stream), $streams[1]));
    }

    public function test_visitors_get_only_the_preview_and_buyers_all_of_it(): void
    {
        $material = $this->upload($this->teacher());

        $this->assertStringStartsWith('uploads/educators/paid-materials/', $material->file_path);
        $this->assertSame('2 of 5 pages', $material->previewLabel());
        $preview = $this->pdfText(public_path($material->preview_file_path));
        $this->assertStringContainsString('SECRET-PAGE-2', $preview);
        $this->assertStringNotContainsString('SECRET-PAGE-3', $preview);
        $this->assertStringContainsString('SECRET-PAGE-5', $this->pdfText(public_path($material->file_path)));

        $file = route('study-materials.file', [$material->slug, 'file']);
        $buyer = $this->user();
        auth()->logout();
        $this->get(route('study-materials.show', $material->slug))->assertOk()
            ->assertSee($material->preview_file_path, false)->assertSee('Free preview: 2 of 5 pages')
            ->assertDontSee($material->file_path, false)->assertDontSee($file, false);
        $this->get(route('study-materials.notes'))->assertOk()->assertSee('Paid · ₹100.00');
        $this->get(route('education.hub'))->assertOk()->assertSee('Paid ₹100.00')->assertDontSee($material->file_path, false);
        $this->get($file)->assertForbidden();
        $this->actingAs($buyer)->get($file)->assertForbidden();
        $this->actingAs($buyer)->get(route('study-materials.download', $material->slug))->assertForbidden();

        $this->sell($material, $buyer);
        $this->actingAs($buyer)->get($file)->assertOk();
        $this->actingAs($buyer)->get(route('study-materials.show', $material->slug))->assertOk()->assertSee($file, false)->assertSee('Purchased')->assertDontSee('Free preview');
        $this->actingAs($buyer)->get(route('study-materials.purchases'))->assertOk()->assertSee('Motion');

        // An edit waiting for approval doesn't lock the buyer out, and the teacher can't delete it
        $material->forceFill(['status' => 'pending'])->save();
        $this->actingAs($buyer)->get(route('study-materials.download', $material->slug))->assertOk();
        $this->actingAs($this->user())->get(route('study-materials.show', $material->slug))->assertNotFound();
        $this->actingAs($material->user)->deleteJson(route('educator.materials.destroy', $material))->assertStatus(422);

        // Free again: back in the public folder, no preview
        $material->forceFill(['is_free' => true, 'price' => null])->save();
        $old = $material->preview_file_path;
        StudyMaterialPaidFiles::sync($material);
        StudyMaterialPreview::sync($material);
        $this->assertStringStartsWith('uploads/educators/materials/', $material->fresh()->file_path);
        $this->assertFileDoesNotExist(public_path($old));
    }

    public function test_a_written_note_is_cut_and_a_one_page_pdf_has_no_preview(): void
    {
        $teacher = $this->teacher();
        $written = $this->upload($teacher, [
            'title' => 'Written', 'file' => null, 'preview_percent' => '20',
            'meta' => ['content_mode' => 'custom', 'custom_note_html' => '<p>'.str_repeat('hindi नोट ', 40).'</p><p>THE-END</p>'],
        ]);
        $this->assertStringContainsString('नोट', $written->previewHtml());
        $this->assertStringNotContainsString('THE-END', $written->previewHtml());
        $this->assertLessThan(120, mb_strlen(strip_tags($written->previewHtml())));
        auth()->logout();
        $this->get(route('study-materials.show', $written->slug))->assertOk()->assertDontSee('THE-END')->assertSee('Free preview: the first 20%');

        $onePage = $this->upload($teacher, ['title' => 'One', 'file' => UploadedFile::fake()->createWithContent('one.pdf', $this->pdf(1))]);
        $this->assertNull($onePage->previewFileUrl());
        $this->get(route('educator.materials.show', $onePage))->assertOk()->assertSee('None: visitors see nothing');

        $sample = $this->upload($teacher, ['title' => 'Sample', 'preview_file' => UploadedFile::fake()->image('sample.jpg', 300, 400)]);
        $this->assertSame('A sample', $sample->previewLabel());
        $this->assertStringEndsWith('.jpg', $sample->preview_file_path);
    }

    public function test_only_teachers_can_sell_and_a_price_is_needed(): void
    {
        $teacher = $this->teacher();
        $this->actingAs($teacher->user)->get(route('educator.materials.create'))->assertOk()
            ->assertSee('This is a paid study material')->assertSee('make sure to add your bank details')->assertSee('#edu-section-bank', false);
        $this->postJson(route('educator.materials.store'), [
            'title' => 'X', 'material_type' => 'notes', 'terms_accepted' => '1', 'is_paid' => '1', 'file' => UploadedFile::fake()->createWithContent('a.pdf', $this->pdf(2)),
        ])->assertStatus(422)->assertJsonValidationErrors('price');

        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.materials.create'))->assertOk()->assertDontSee('This is a paid study material');
        $this->postJson(route('admin.materials.store'), [
            'title' => 'By admin', 'material_type' => 'notes', 'terms_accepted' => '1', 'is_paid' => '1', 'price' => '50', 'file' => UploadedFile::fake()->createWithContent('a.pdf', $this->pdf(2)),
        ])->assertOk();
        $this->assertFalse(StudyMaterial::query()->where('title', 'By admin')->firstOrFail()->isPaidMaterial());
    }

    public function test_bank_details_are_checked_and_stored_encrypted(): void
    {
        $teacher = $this->teacher();
        $details = [
            'account_holder_name' => 'Asha Rao', 'bank_name' => 'SBI', 'account_type' => 'savings', 'ifsc_code' => 'sbin0001234',
            'account_number' => '1234 5678 9012', 'account_number_confirmation' => '123456789012',
        ];
        $this->actingAs($teacher->user)->put(route('educator.bank-details.update'), ['ifsc_code' => 'BAD'] + $details)->assertSessionHasErrorsIn('bank', 'ifsc_code');
        $this->put(route('educator.bank-details.update'), ['account_number_confirmation' => '1'] + $details)->assertSessionHasErrorsIn('bank', 'account_number');
        $this->put(route('educator.bank-details.update'), $details)->assertSessionHasNoErrors();

        $this->assertSame('123456789012', $teacher->bankAccount()->first()->account_number);
        $this->assertStringNotContainsString('123456789012', DB::table('educator_bank_accounts')->value('account_number'));
        $this->get(route('educator.profile.edit'))->assertOk()->assertSee('XXXX9012')->assertDontSee('123456789012');

        // Saved again without the number: it is kept
        $this->put(route('educator.bank-details.update'), ['account_number' => '', 'account_number_confirmation' => '', 'bank_name' => 'HDFC'] + $details)->assertSessionHasNoErrors();
        $this->assertSame('123456789012', $teacher->bankAccount()->first()->account_number);
        $this->assertSame('HDFC', $teacher->bankAccount()->first()->bank_name);
    }

    public function test_buying_notifies_everyone_and_the_month_is_paid_out_once(): void
    {
        $teacher = $this->teacher();
        $material = $this->upload($teacher);
        $admin = $this->user('admin');
        $buyer = $this->user();

        $this->actingAs($buyer)->postJson(route('study-materials.payment.submit'), [
            'study_material_id' => $material->id, 'screenshot' => UploadedFile::fake()->image('pay.png'), 'transaction_reference' => 'UTR1',
        ])->assertOk();
        $this->assertSame('Payment proof received', $buyer->notifications()->first()->data['title']);

        $submission = ListingPaymentSubmission::query()->firstOrFail();
        $this->actingAs($admin)->get(route('admin.listing-payments.show', $submission))->assertOk()->assertSee('Asha');
        $this->postJson(route('admin.listing-payments.approve', $submission))->assertOk();
        $this->postJson(route('admin.listing-payments.approve', $submission))->assertStatus(422);
        $this->sell($material);

        $this->assertSame(['10.00', '90.00'], [TeacherEarning::query()->first()->commission_amount, TeacherEarning::query()->first()->net_amount]);
        $this->assertSame(2, TeacherEarning::query()->count());
        $this->assertSame(2, $teacher->user->notifications()->get()->filter(fn ($n) => $n->data['title'] === 'Study material sold')->count());
        Mail::assertSent(StudyMaterialSaleMail::class, fn ($mail) => str_contains($mail->render(), '₹90.00') && $mail->hasTo($teacher->user->email));

        $month = now()->format('Y-m');
        $this->actingAs($admin)->get(route('admin.teacher-payouts.index', ['month' => $month]))->assertOk()->assertSee('₹180.00')->assertSee('Missing');
        $this->get(route('admin.teacher-payouts.show', [$teacher, 'month' => $month]))->assertOk()->assertSee('not added their bank details');

        $pay = ['month' => $month, 'amount' => '180', 'method' => 'bank_transfer', 'reference' => 'UTR9', 'paid_on' => now()->toDateString(), 'expected_sales' => 2];
        $this->post(route('admin.teacher-payouts.store', $teacher), ['reference' => ''] + $pay)->assertSessionHasErrors('reference');
        $this->post(route('admin.teacher-payouts.store', $teacher), ['expected_sales' => 1] + $pay)->assertSessionHasErrors('amount');
        $this->post(route('admin.teacher-payouts.store', $teacher), ['amount' => '201'] + $pay)->assertSessionHasErrors('amount');
        $this->assertSame(0, TeacherPayout::query()->count());
        $this->post(route('admin.teacher-payouts.store', $teacher), $pay)->assertSessionHasNoErrors();
        $this->post(route('admin.teacher-payouts.store', $teacher), $pay)->assertSessionHasErrors('amount');
        $this->assertSame(['180.00', '20.00'], [TeacherPayout::query()->sole()->amount, TeacherPayout::query()->sole()->commission_amount]);
        $this->assertSame('paid', TeacherPayoutService::monthSummary(now())->first()['status']);

        $this->actingAs($teacher->user)->get(route('educator.earnings.index'))->assertOk()->assertSee('UTR9')->assertSee('₹180.00');
        $this->get(route('admin.teacher-payouts.index'))->assertRedirect();

        // A later sale of the month leaves it partly paid; a cancelled record makes all of it unpaid
        $this->sell($material);
        $this->assertSame('partly_paid', TeacherPayoutService::monthSummary(now())->first()['status']);
        $this->actingAs($admin)->post(route('admin.teacher-payouts.cancel', TeacherPayout::query()->sole()))->assertSessionHasNoErrors();
        $this->assertSame([270.0, 0.0], [TeacherPayoutService::monthSummary(now())->first()['due'], TeacherPayoutService::monthSummary(now())->first()['paid']]);

        // A new commission counts for later sales only
        $this->put(route('admin.teacher-payouts.commission'), ['commission' => '25'])->assertSessionHasNoErrors();
        $this->sell($material);
        $this->assertSame(['10.00', '25.00'], [TeacherEarning::query()->oldest('id')->first()->commission_percent, TeacherEarning::query()->latest('id')->first()->commission_percent]);

        $this->assertSame(0, TeacherPayoutService::remindAdmins());
        $this->travelTo(now()->addMonthNoOverflow()->startOfMonth()->addHours(9));
        $this->assertSame(1, TeacherPayoutService::remindAdmins());
    }

    public function test_a_declined_payment_opens_nothing_and_employees_cannot_see_payouts(): void
    {
        $teacher = $this->teacher();
        $material = $this->upload($teacher);
        $buyer = $this->user();
        $submission = ListingPaymentSubmission::query()->create([
            'user_id' => $buyer->id, 'listing_type' => 'study_material', 'listing_id' => $material->id,
            'amount' => 100, 'screenshot_path' => 'x.png', 'status' => 'pending', 'submitted_at' => now(),
        ]);
        ListingPaymentReviewService::reject($submission, $this->user('admin'), 'Amount is less');

        $this->actingAs($buyer)->get(route('study-materials.file', [$material->slug, 'file']))->assertForbidden();
        $this->get(route('study-materials.show', $material->slug))->assertOk()->assertSee('Amount is less')->assertSee('studyMaterialPaymentModal', false);
        $this->assertSame(0, TeacherEarning::query()->count());

        auth()->logout();
        $employee = Employee::query()->create(['name' => 'E', 'email' => 'e@example.com', 'password' => 'x', 'is_active' => true, 'email_verified_at' => now()]);
        $this->assertNull(ModulePermissions::moduleForAdminRoute('admin.teacher-payouts.index'));
        $this->actingAs($employee, 'employee')->get(route('admin.teacher-payouts.show', $teacher))->assertForbidden();
    }
}
