<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\Specialization;
use App\Livewire\UserProfile;
use App\Mail\AppointmentConfirmedMail;
use App\Models\Blog;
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

    public function test_the_hero_links_specialties_with_their_lowest_price(): void
    {
        $cheaper = $this->service->replicate()->fill(['name' => 'Short visit', 'price' => 900.50]);
        $cheaper->save();
        $this->get('/')->assertSee('from THB 1,500')->assertDontSee('from THB 900');

        $this->doctor->services()->attach($cheaper);
        $this->get('/')
            ->assertSee('from THB 900.50')
            ->assertSee('booking?specialization=cardiology', false)
            ->assertSee('Our 8 specialties')
            ->assertSee('No treatments yet');

        foreach (Specialization::cases() as $specialty) {
            $this->get('/')->assertSee("booking?specialization={$specialty->value}", false);
        }
    }

    public function test_emails_use_the_brand_navy_for_links(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);

        $this->assertMatchesRegularExpression('/<a href="[^"]*\/appointments"[^>]*color: #0f2a5f/', (new AppointmentConfirmedMail($appointment))->render());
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
