<?php

namespace App\Livewire\BookingWizard;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\Specialization;
use App\Enums\TimeSlotStatus;
use App\Exceptions\BookingUnavailable;
use App\Livewire\Concerns\ThrottlesLogins;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\DoctorAvailability;
use App\Services\PromptPayQr;
use App\Support\DemoMode;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Session;
use Livewire\Component;
use Livewire\WithFileUploads;

class BookingWizard extends Component
{
    use ThrottlesLogins, WithFileUploads;

    private const BUSY = 'You already have another visit at this time. Please choose another time.';

    // Choices are kept in the session, so a refresh or signing in does not lose them.
    #[Session]
    public int $step = 1;

    // Step 1 selections
    #[Session]
    public ?string $specialization = null;
    #[Session]
    public ?int $serviceId = null;

    // Step 2 selections
    #[Session]
    public ?int $doctorId = null;

    // Step 3 selections
    #[Session]
    public ?string $date = null;
    #[Session]
    public ?int $timeSlotId = null;

    // Step 4 User & Patient info
    public bool $isLogin = false; // toggle between login & register
    public string $loginEmail = '';
    public string $loginPassword = '';

    public string $registerName = '';
    public string $registerEmail = '';
    public string $registerPassword = '';

    public string $dob = '';
    public string $weight = '';
    public string $height = '';

    // Step 5 Online Payment info
    public string $paymentMethod = '';
    public $screenshot;
    public bool $useSampleReceipt = false;

    public function mount()
    {
        $this->paymentMethod = array_key_first($this->paymentOptions) ?? '';

        if (Auth::check() && Auth::user()->role !== Role::PATIENT) {
            return $this->redirect('/admin');
        }

        if (Auth::check()) {
            $this->loadPatientDetails();
        }

        // Links from the home page choose a specialty.
        $requested = request()->query('specialization');
        $requested = is_string($requested) ? Specialization::tryFrom($requested) : null;

        if ($requested && $requested->value !== $this->specialization) {
            $this->startOver();
            $this->specialization = $requested->value;
        }

        $this->dropStaleChoices();
    }

    /**
     * Saved choices may no longer be possible, so go back to the first step that needs attention.
     */
    protected function dropStaleChoices(): void
    {
        if ($this->serviceId && ! $this->selectedService) {
            $this->reset('serviceId');
        }

        if ($this->doctorId && ! $this->doctors->contains('id', $this->doctorId)) {
            $this->reset('doctorId');
        }

        $slot = $this->selectedTimeSlot;

        if ($slot && (! $slot->isBookable() || $slot->schedule->doctor_id !== $this->doctorId)) {
            $this->reset('timeSlotId');
        }

        $hasDetails = Auth::check() && $this->dob !== '' && $this->weight !== '' && $this->height !== '';

        $this->step = max(1, min($this->step, match (true) {
            $this->isClosed, ! $this->serviceId => 1,
            ! $this->doctorId => 2,
            ! $this->timeSlotId => 3,
            ! $hasDetails, $this->hasReachedPendingLimit => 4,
            default => 5,
        }));
    }

    public function startOver(): void
    {
        $this->reset('step', 'specialization', 'serviceId', 'doctorId', 'date', 'timeSlotId', 'screenshot', 'useSampleReceipt');
        $this->resetErrorBag();
        $this->dispatch('wizard-step-changed');
    }

    /**
     * Booking online is impossible while the clinic has set up no way to pay.
     */
    public function getIsClosedProperty(): bool
    {
        return $this->paymentOptions === [];
    }

    /**
     * @return array<string, string>
     */
    public function getPaymentOptionsProperty(): array
    {
        return PaymentMethod::onlineOptions();
    }

    /**
     * A PromptPay QR for the exact price of the selected service.
     */
    public function getPromptPayQrProperty(): ?string
    {
        $promptPayId = config('clinic.payment.promptpay_id');

        return $promptPayId && $this->selectedService
            ? app(PromptPayQr::class)->dataUri($promptPayId, (float) $this->selectedService->price)
            : null;
    }

    public function getServicesProperty()
    {
        if (!$this->specialization) {
            return collect();
        }
        return Service::where('specialization', $this->specialization)->get();
    }

    public function getSelectedServiceProperty()
    {
        return $this->serviceId ? Service::find($this->serviceId) : null;
    }

    public function getDoctorsProperty()
    {
        if (!$this->specialization) {
            return collect();
        }
        // Doctors with matching specialization who offer the selected service
        return Doctor::practicing()
            ->where('specialization', $this->specialization)
            ->whereHas('services', fn ($query) => $query->whereKey($this->serviceId))
            ->with('user')
            ->get();
    }

    /**
     * Each listed doctor's first free time.
     *
     * @return array<int, ?TimeSlot>
     */
    public function getNextSlotsProperty(): array
    {
        $availability = app(DoctorAvailability::class);

        return $this->doctors->mapWithKeys(fn (Doctor $doctor) => [$doctor->id => $availability->nextSlot($doctor->id)])->all();
    }

    public function getSelectedDoctorProperty()
    {
        return $this->doctorId ? Doctor::find($this->doctorId) : null;
    }

    public function getAvailableDatesProperty()
    {
        if (!$this->doctorId) {
            return collect();
        }

        return app(DoctorAvailability::class)->dates($this->doctorId);
    }

    public function getTimeSlotsProperty()
    {
        if (!$this->doctorId || !$this->date) {
            return collect();
        }

        return app(DoctorAvailability::class)->slots($this->doctorId, $this->date);
    }

    public function getSelectedTimeSlotProperty()
    {
        return $this->timeSlotId ? TimeSlot::find($this->timeSlotId) : null;
    }

    public function selectSpecialization($value)
    {
        if (! Specialization::tryFrom($value)) {
            return;
        }

        if ($value !== $this->specialization) {
            $this->discardReceipt();
        }

        $this->specialization = $value;
        $this->serviceId = null;
        $this->doctorId = null;
        $this->date = null;
        $this->timeSlotId = null;
    }

    public function selectService($id)
    {
        // A receipt shows the price of one treatment.
        if ($id !== $this->serviceId) {
            $this->discardReceipt();
        }

        $this->serviceId = $id;
        $this->doctorId = null;
        $this->date = null;
        $this->timeSlotId = null;
        $this->goToStep(2);
    }

    public function selectDoctor($id)
    {
        $this->doctorId = $id;
        $this->date = null;
        $this->timeSlotId = null;

        // Open on the first day with a free time.
        $this->date = app(DoctorAvailability::class)->nextSlot((int) $id)?->schedule->date->format('Y-m-d')
            ?? $this->availableDates->first()?->format('Y-m-d');

        $this->goToStep(3);
    }

    /**
     * A slot belongs to one date, so changing the date discards the selection.
     */
    public function updatedDate(): void
    {
        $this->date = rescue(fn () => Carbon::parse($this->date)->format('Y-m-d'), report: false);
        $this->timeSlotId = null;
    }

    public function selectTimeSlot($id)
    {
        $slot = TimeSlot::find($id);
        if ($slot?->isBookable()) {
            $this->timeSlotId = $id;
            $this->resetErrorBag('timeSlotId');
        }
    }

    public function goToStep($targetStep)
    {
        $targetStep = (int) $targetStep;

        if ($targetStep < $this->step) {
            $this->step = max(1, $targetStep);
            $this->resetErrorBag();
            $this->dispatch('wizard-step-changed');

            return;
        }

        if ($this->isClosed) {
            return;
        }

        if ($targetStep === 2) {
            $this->validate([
                'specialization' => 'required',
                'serviceId' => 'required|exists:services,id',
            ]);
        }

        if ($targetStep === 3) {
            $this->validate([
                'doctorId' => 'required|exists:doctors,id',
            ]);
        }

        if ($targetStep === 4) {
            $this->validate([
                'date' => 'required|date',
                'timeSlotId' => 'required|exists:time_slots,id',
            ]);
        }

        if ($targetStep === 5) {
            $wasGuest = Auth::guest();
            $canContinue = $this->handleStep4Validation();

            // Reload after signing in, so the page header shows the account. The session keeps the choices.
            if ($wasGuest && Auth::check()) {
                $this->step = $canContinue ? 5 : 4;
                $this->redirectRoute('booking');

                return;
            }

            if (! $canContinue || $this->hasReachedPendingLimit) {
                return;
            }

            // Find out before the patient pays, not after.
            if ($problem = $this->slotProblem($this->selectedTimeSlot)) {
                $this->returnToSlotSelection($problem);

                return;
            }
        }

        $this->step = $targetStep;
        $this->dispatch('wizard-step-changed');
    }

    /**
     * Sign in or register the patient if needed, and validate their details.
     *
     * @return bool whether the wizard may continue
     */
    protected function handleStep4Validation(): bool
    {
        $detailRules = Patient::detailRules();

        if (Auth::check()) {
            $this->validate($detailRules);
        } elseif ($this->isLogin) {
            $this->validate([
                'loginEmail' => 'required|email',
                'loginPassword' => 'required',
            ]);

            if (! $this->attemptLogin($this->loginEmail, $this->loginPassword, 'loginEmail')) {
                return false;
            }

            $this->reset('loginPassword');
            $this->loadPatientDetails();
        } else {
            $this->throttleRegistration('registerEmail');
            $this->registerEmail = User::normalizeEmail($this->registerEmail);

            $this->validate([
                'registerName' => 'required|string|max:255',
                'registerEmail' => 'required|email|max:255|unique:users,email',
                'registerPassword' => 'required|min:8',
                ...$detailRules,
            ]);

            $user = DB::transaction(function () {
                $user = User::create([
                    'name' => $this->registerName,
                    'email' => $this->registerEmail,
                    'password' => Hash::make($this->registerPassword),
                    'role' => Role::PATIENT,
                ]);

                Patient::create([
                    'user_id' => $user->id,
                    'dob' => $this->dob,
                    'weight' => $this->weight,
                    'height' => $this->height,
                ]);

                return $user;
            });

            $this->reset('registerPassword');
            Auth::login($user);
            event(new Registered($user));
        }

        if (Auth::user()->role !== Role::PATIENT) {
            $this->redirect('/admin');

            return false;
        }

        // A patient who just signed in without saved details stays here to add them.
        return $this->dob !== '' && $this->weight !== '' && $this->height !== '';
    }

    protected function loadPatientDetails(): void
    {
        $patient = Auth::user()->patient;

        if ($patient) {
            $this->dob = $patient->dob?->format('Y-m-d') ?? '';
            $this->weight = $patient->weight ?? '';
            $this->height = $patient->height ?? '';
        }
    }

    public function submitBooking()
    {
        if (! $this->handleStep4Validation()) {
            $this->step = 4;

            return;
        }

        // Checked here as well, because the browser can set the property.
        $useSample = $this->useSampleReceipt && ! $this->screenshot && DemoMode::active();

        $this->validate([
            'paymentMethod' => ['required', Rule::in(array_keys($this->paymentOptions))],
            ...($useSample ? [] : $this->receiptRules()),
        ]);

        $screenshotPath = null;

        try {
            $appointment = DB::transaction(function () use (&$screenshotPath, $useSample) {
                // Lock the patient first, so their parallel requests cannot slip past the checks below together.
                Patient::where('user_id', Auth::id())->lockForUpdate()->first();

                $timeSlot = TimeSlot::where('id', $this->timeSlotId)
                    ->lockForUpdate()
                    ->first();

                if ($problem = $this->slotProblem($timeSlot)) {
                    throw new BookingUnavailable($problem);
                }

                // Livewire properties can be changed by the browser, so the doctor comes
                // from the slot, and the service must be one that doctor offers.
                $doctor = $timeSlot->schedule->doctor;
                $service = $doctor->services()->whereKey($this->serviceId)->first();

                if ($doctor->id !== $this->doctorId || !$service || $doctor->user->role !== Role::DOCTOR) {
                    throw new BookingUnavailable('This time slot does not match the selected doctor and service. Please choose again.');
                }

                $user = Auth::user();
                // Ensure patient profile is created or updated
                $patient = $user->patient;
                if (!$patient) {
                    $patient = Patient::create([
                        'user_id' => $user->id,
                        'dob' => $this->dob,
                        'weight' => $this->weight,
                        'height' => $this->height,
                    ]);
                } else {
                    $patient->update([
                        'dob' => $this->dob,
                        'weight' => $this->weight,
                        'height' => $this->height,
                    ]);
                }

                if ($patient->isBusyDuring($timeSlot)) {
                    throw new BookingUnavailable(self::BUSY);
                }

                if ($patient->hasReachedPendingLimit()) {
                    throw new BookingUnavailable('You already have the maximum number of bookings awaiting review. Please wait for the clinic to confirm them.');
                }

                $appointment = Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'service_id' => $service->id,
                    'time_slot_id' => $timeSlot->id,
                    'status' => AppointmentStatus::PENDING,
                ]);

                $timeSlot->update([
                    'status' => TimeSlotStatus::BOOKED
                ]);

                $screenshotPath = $useSample
                    ? $this->storeSampleReceipt()
                    : $this->screenshot->store('payments', Payment::RECEIPT_DISK);
                Payment::create([
                    'appointment_id' => $appointment->id,
                    'amount' => $service->price,
                    'method' => PaymentMethod::from($this->paymentMethod),
                    'status' => PaymentStatus::PENDING,
                    'screenshot' => $screenshotPath,
                    'paid_at' => null, // Left null until Admin verifies and approves payment
                ]);

                return $appointment;
            });

            $this->startOver();

            return $this->redirectRoute('appointments.booked', $appointment);

        } catch (BookingUnavailable $e) {
            $this->returnToSlotSelection($e->getMessage(), $screenshotPath);
        } catch (UniqueConstraintViolationException $e) {
            report($e);
            $this->returnToSlotSelection('This time slot is no longer available. Please choose another.', $screenshotPath);
        } catch (\Exception $e) {
            report($e);
            $this->returnToSlotSelection('We could not complete your booking. Please try again.', $screenshotPath);
        }
    }

    public function updatedScreenshot(): void
    {
        $this->useSampleReceipt = false;

        if (! $this->screenshot) {
            return;
        }

        try {
            $this->validate($this->receiptRules());
        } catch (ValidationException $e) {
            // Do not keep a file that cannot be used.
            $this->reset('screenshot');

            throw $e;
        }
    }

    public function updatedUseSampleReceipt(): void
    {
        $this->reset('screenshot');
        $this->resetErrorBag('screenshot');
    }

    /**
     * @return array<string, string>
     */
    protected function receiptRules(): array
    {
        return ['screenshot' => 'required|image|max:5120']; // 5 MB
    }

    protected function storeSampleReceipt(): string
    {
        $path = 'payments/'.Str::uuid().'.png';
        Storage::disk(Payment::RECEIPT_DISK)->put($path, file_get_contents(resource_path('demo/sample-receipt.png')));

        return $path;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'registerName' => 'full name',
            'registerEmail' => 'email address',
            'registerPassword' => 'password',
            'loginEmail' => 'email address',
            'loginPassword' => 'password',
            'dob' => 'date of birth',
            'doctorId' => 'doctor',
            'serviceId' => 'treatment',
            'timeSlotId' => 'time',
            'screenshot' => 'receipt',
        ];
    }

    /**
     * Whether the signed-in patient must wait for the clinic before booking again.
     */
    public function getHasReachedPendingLimitProperty(): bool
    {
        return (bool) Auth::user()?->patient?->hasReachedPendingLimit();
    }

    /**
     * Why this time cannot be booked, or null when it can.
     */
    protected function slotProblem(?TimeSlot $slot): ?string
    {
        return match (true) {
            ! $slot?->isBookable() => 'This time slot is no longer available. Please choose another.',
            (bool) Auth::user()?->patient?->isBusyDuring($slot) => self::BUSY,
            default => null,
        };
    }

    protected function discardReceipt(): void
    {
        $this->reset('screenshot', 'useSampleReceipt');
        $this->resetErrorBag('screenshot');
    }

    protected function returnToSlotSelection(string $message, ?string $orphanedScreenshot = null): void
    {
        // The upload itself stays in the wizard, so nobody has to pay or upload twice.
        if ($this->screenshot || $this->useSampleReceipt) {
            $message .= ' We kept your receipt, so you do not need to pay again.';
        }

        if ($orphanedScreenshot) {
            Storage::disk(Payment::RECEIPT_DISK)->delete($orphanedScreenshot);
        }

        $this->timeSlotId = null;
        $this->addError('timeSlotId', $message);
        $this->step = 3;
        $this->dispatch('wizard-step-changed');
    }

    public function render()
    {
        return view('livewire.booking-wizard')
            ->layout('components.layouts.app', ['title' => 'Book an appointment']);
    }
}
