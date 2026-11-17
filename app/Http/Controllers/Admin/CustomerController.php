<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CustomerInvitation;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Display a searchable listing of business customers.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('company_name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/customers/index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new business customer.
     */
    public function create(): Response
    {
        return Inertia::render('admin/customers/create');
    }

    /**
     * Store a newly created business customer.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->customerRules());

        /** @var User $user */
        $user = DB::transaction(function () use ($validated): User {
            $customer = Customer::create($validated);

            $customerRole = Role::firstOrCreate(
                ['name' => 'customer'],
                ['display_name' => 'Klant']
            );

            return User::create([
                'name' => $customer->contact_name,
                'email' => $customer->email,
                'password' => Str::random(64),
                'role_id' => $customerRole->id,
                'customer_id' => $customer->id,
            ]);
        });

        $token = $this->passwordBroker()->createToken($user);

        $user->notify(new CustomerInvitation($token));

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'De zakelijke klant is succesvol aangemaakt.');
    }

    /**
     * Show the form for editing an existing business customer.
     *
     * Include the customer's weekly opening hours, delivery windows
     * and exceptional schedule dates.
     */
    public function edit(Customer $customer): Response
    {
        $weeklySchedules = $customer->weeklySchedules()
            ->orderBy('day_of_week')
            ->orderBy('type')
            ->orderBy('start_time')
            ->get([
                'id',
                'day_of_week',
                'type',
                'start_time',
                'end_time',
            ]);

        $scheduleExceptions = $customer->scheduleExceptions()
            ->orderBy('date')
            ->orderBy('type')
            ->orderBy('start_time')
            ->get([
                'id',
                'date',
                'type',
                'is_closed',
                'start_time',
                'end_time',
                'reason',
            ]);

        return Inertia::render('admin/customers/edit', [
            'customer' => $customer,
            'weeklySchedules' => $weeklySchedules,
            'scheduleExceptions' => $scheduleExceptions,
        ]);
    }

    /**
     * Update an existing business customer.
     */
    public function update(
        Request $request,
        Customer $customer
    ): RedirectResponse {
        /** @var User|null $existingUser */
        $existingUser = $customer->users()->first();

        $validated = $request->validate(
            $this->customerRules($existingUser?->id)
        );

        /**
         * @var array{type: 'invitation'|'verification', user: User}|null $notification
         */
        $notification = DB::transaction(
            function () use ($customer, $validated): ?array {
                /** @var User|null $user */
                $user = $customer->users()->first();

                if ($user === null) {
                    $customer->update($validated);

                    return null;
                }

                $oldEmail = $user->email;
                $emailChanged = $oldEmail !== $validated['email'];

                /*
                 * Invalidate the old invitation token before changing
                 * the email address used by the password broker.
                 */
                if ($emailChanged) {
                    $this->passwordBroker()->deleteToken($user);
                }

                $customer->update($validated);

                $user->name = $customer->contact_name;
                $user->email = $customer->email;

                if ($emailChanged) {
                    $user->email_verified_at = null;
                }

                $user->save();

                if (! $emailChanged) {
                    return null;
                }

                /*
                 * An account without a first password activation
                 * receives a new invitation at the updated address.
                 */
                if ($user->password_activated_at === null) {
                    return [
                        'type' => 'invitation',
                        'user' => $user,
                    ];
                }

                /*
                 * An activated account keeps its password but must
                 * verify the updated email address.
                 */
                return [
                    'type' => 'verification',
                    'user' => $user,
                ];
            }
        );

        /*
         * Send notifications only after the customer and user
         * records have been successfully updated.
         */
        if ($notification !== null) {
            /** @var User $user */
            $user = $notification['user'];

            if ($notification['type'] === 'invitation') {
                $token = $this->passwordBroker()->createToken($user);

                $user->notify(new CustomerInvitation($token));
            } else {
                $user->sendEmailVerificationNotification();
            }
        }

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'De klantgegevens zijn succesvol bijgewerkt.');
    }

    /**
     * Resolve the concrete Laravel password broker.
     *
     * The concrete broker exposes token management methods that
     * some PHP language servers cannot resolve through the contract.
     */
    private function passwordBroker(): PasswordBroker
    {
        /** @var PasswordBroker $broker */
        $broker = Password::broker();

        return $broker;
    }

    /**
     * Validation rules shared by customer creation and updates.
     *
     * @return array<string, array<int, mixed>>
     */
    private function customerRules(?int $ignoreUserId = null): array
    {
        $emailUniqueRule = Rule::unique('users', 'email');

        if ($ignoreUserId !== null) {
            $emailUniqueRule->ignore($ignoreUserId);
        }

        return [
            'company_name' => ['required', 'string', 'max:255'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                $emailUniqueRule,
            ],
            'phone' => ['nullable', 'string', 'max:50'],

            'billing_street' => ['nullable', 'string', 'max:255'],
            'billing_number' => ['nullable', 'string', 'max:50'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_country' => ['required', 'string', 'size:2'],

            'delivery_street' => ['nullable', 'string', 'max:255'],
            'delivery_number' => ['nullable', 'string', 'max:50'],
            'delivery_postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_city' => ['nullable', 'string', 'max:255'],
            'delivery_country' => ['required', 'string', 'size:2'],
            'delivery_instructions' => ['nullable', 'string', 'max:2000'],

            'is_active' => ['required', 'boolean'],
        ];
    }
}
