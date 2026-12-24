<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    // Display all addresses
    public function index()
    {
        $addresses = auth()->user()->addresses()
            ->latest()
            ->get();

        return view('users::addresses.index', compact('addresses'));
    }

    // Show add address form
    public function create()
    {
        return view('users::addresses.create');
    }

    // Save new address
    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data) {
            $user = auth()->user();

            $makeDefault = !empty($data['is_default'])
                || !$user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $data['is_default'] = $makeDefault;

            $user->addresses()->create($data);
        });

        return redirect()->route('account.addresses.index')
            ->with('success', 'Address added successfully!');
    }

    // Show edit address form
    public function edit(Address $address)
    {
        abort_unless($address->user_id === auth()->id(), 403);

        return view('users::addresses.edit', compact('address'));
    }

    // Update address
    public function update(Request $request, Address $address)
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $data = $request->validate([
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $address) {
            $user = auth()->user();

            if (!empty($data['is_default'])) {
                $user->addresses()->update(['is_default' => false]);
            }

            $data['is_default'] = !empty($data['is_default']);

            $address->update($data);
        });

        return redirect()->route('account.addresses.index')
            ->with('success', 'Address updated successfully!');
    }

    // Delete address
    public function destroy(Address $address)
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $wasDefault = $address->is_default;

        DB::transaction(function () use ($address, $wasDefault) {
            $user = auth()->user();

            $address->delete();

            if ($wasDefault) {
                $nextAddress = $user->addresses()->latest()->first();

                if ($nextAddress) {
                    $nextAddress->update(['is_default' => true]);
                }
            }
        });

        return redirect()->route('account.addresses.index')
            ->with('success', 'Address deleted successfully!');
    }

    // Set an address as default
    public function setDefault(Address $address)
    {
        abort_unless($address->user_id === auth()->id(), 403);

        DB::transaction(function () use ($address) {
            $user = auth()->user();

            $user->addresses()->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Default address updated!');
    }
}
