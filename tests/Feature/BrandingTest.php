<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Livewire\UserProfile;
use App\Mail\AppointmentConfirmedMail;
use App\Models\Blog;
use App\Services\DoctorAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_every_public_page_has_its_own_title_and_the_brand_icons(): void
    {
        Blog::create(['title' => 'Healthy hearts', 'slug' => 'hearts', 'description' => '<p>Walk daily.</p>', 'user_id' => $this->doctor->user_id]);
        $titles = [];

        foreach (['/', '/booking', '/login', '/register', '/forgot-password', '/blogs', '/blogs/hearts'] as $url) {
            $html = $this->get($url)->assertOk()
                ->assertSee('favicon.svg')
                ->assertSee('apple-touch-icon.png')
                ->assertSee('<meta name="description"', false)
                ->assertSee('og:image')
                ->assertDontSee('Antigravity')
                ->assertDontSee('yourpage')
                ->getContent();
            preg_match('/<title>(.*?)<\/title>/s', $html, $title);
            $titles[] = $title[1];
        }

        $this->assertSame($titles, array_unique($titles));
        $this->get('/admin/login')->assertOk()->assertSee('favicon.svg');
        $this->get('/missing')->assertNotFound()->assertSee('Page not found')->assertSee('favicon.svg');

        foreach (['favicon.svg', 'favicon.ico', 'apple-touch-icon.png', 'og-image.png'] as $file) {
            $this->assertGreaterThan(200, filesize(public_path($file)));
        }
    }

    public function test_the_home_page_only_shows_real_figures_and_services(): void
    {
        $this->get('/')
            ->assertSee('Consultation 1500')
            ->assertSee('booking?specialization=cardiology', false)
            ->assertDontSee('10k+')
            ->assertDontSee('What Our Patients Say');
    }

    public function test_the_hero_lists_the_soonest_free_doctors_first(): void
    {
        $busy = $this->doctor;
        $busy->user->update(['name' => 'Dr. Later Free']);
        $this->createSlots(1)->each->update(['status' => TimeSlotStatus::UNAVAILABLE]);
        $this->createSlots(3);

        $this->doctor = $this->createDoctor($this->service);
        $this->doctor->user->update(['name' => 'Dr. Sooner Free']);
        $this->createSlots(2);

        $this->doctor = $this->createDoctor($this->service);
        $this->doctor->user->update(['name' => 'Dr. Without Treatments']);
        $this->doctor->services()->detach();
        $this->createSlots(1);

        $this->get('/')
            ->assertSeeInOrder(['Next available doctors', 'Dr. Sooner Free', 'Thu, Mar 12', '09:00', 'Dr. Later Free', 'Fri, Mar 13', '09:00'])
            ->assertDontSee('Dr. Without Treatments');
        $this->assertCount(1, app(DoctorAvailability::class)->soonest(1));
    }

    public function test_the_hero_specialty_picker_opens_booking(): void
    {
        $this->get('/')
            ->assertSee('Find your appointment')
            ->assertSee('<option value="cardiology">Cardiology</option>', false);

        $this->get('/booking?specialization=cardiology')->assertOk()->assertSee('Cardiology treatments');
        $this->get('/booking?specialization=')->assertOk()->assertSee('What do you need help with?');
    }

    public function test_the_hero_shows_no_times_while_online_booking_is_closed(): void
    {
        $this->createSlots();
        config(['clinic.payment.promptpay_id' => null]);

        $this->get('/')
            ->assertSee('Meet our doctors')
            ->assertSee($this->doctor->display_name)
            ->assertDontSee('Next available doctors');
    }

    public function test_emails_use_the_brand_blue_for_links(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);

        $this->assertMatchesRegularExpression('/<a href="[^"]*\/appointments"[^>]*color: #1d4ed8/', (new AppointmentConfirmedMail($appointment))->render());
    }

    public function test_contact_buttons_appear_only_when_configured(): void
    {
        $this->get('/')->assertDontSee('Contact the clinic');

        config(['clinic.phone' => '+66 2 123 4567']);
        $this->get('/')->assertSee('tel:+6621234567')->assertDontSee('mailto:');
    }

    public function test_doctors_have_exactly_one_title(): void
    {
        $this->doctor->user->update(['name' => 'Dr. Jane Smith']);
        $this->assertSame('Dr. Jane Smith', $this->doctor->fresh()->display_name);
        $this->doctor->user->update(['name' => 'Drew Barry']);
        $this->assertSame('Dr. Drew Barry', $this->doctor->fresh()->display_name);

        $this->doctor->user->update(['name' => 'Dr. Jane Smith']);
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);
        $email = (new AppointmentConfirmedMail($appointment->fresh()))->render();
        $this->assertStringNotContainsString('Dr. Dr.', $email);
        $this->assertStringContainsString('09:00 - 09:30', $email);
        $this->assertStringContainsString('apple-touch-icon.png', $email);
    }

    public function test_form_fields_are_labelled_and_errors_are_linked(): void
    {
        $this->actingAs($this->createPatient());

        foreach (['/profile' => 8, '/verify-email' => 0] as $url => $fields) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('/<input id="(field-[^"]+)"/', $html, $inputs);
            $this->assertCount($fields, $inputs[1]);

            foreach ($inputs[1] as $id) {
                $this->assertStringContainsString('for="'.$id.'"', $html);
            }
        }

        Livewire::test(UserProfile::class)
            ->set('dob', '')
            ->call('updateProfile')
            ->assertSee('The date of birth field is required.')
            ->assertSeeHtml('aria-describedby="field-dob-error"');
        $this->actingAs($this->createStaff(Role::ADMIN))->get('/admin')->assertOk();
    }
}
