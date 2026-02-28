<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Add address completed
    public function addAddress(Request $request)
    {
        // Validate request input
        $this->directValidation([
            'country' => ['string'],
            'city' => ['string'],
            'full_name' => ['required', 'string'],
            'country_code_primary' => ['required', 'max:10'],
            'primary_number' => ['required', 'numeric'],
            //'country_code_secondary' => ['max:10'],
           // 'secondary_number' => ['numeric'],
            'street_address' => ['required', 'string'],
            'pincode' => ['string'],
            'preference' => ['required', 'string'],
            'primary_address' => ['nullable', 'numeric'],
        ]);

        $user = $request->user();
        $userID = $user->id;
        $preference = strtolower($request->preference);

        // Check if this is the first address
        $hasAddress = Address::where('user_id', $userID)->exists();

        $isPrimary = $hasAddress ? ($request->primary_address ?? 0) : 1;

        DB::beginTransaction();

        try {
            // Duplicate 'home' preference
            if ($preference === 'home') {
                $existingHome = Address::where('user_id', $userID)
                    ->where('preference', 'home')
                    ->first();

                if ($existingHome) {
                    return ResponseHelper::send(412, __('api.error_preference_already_exist'));
                }
            }

            // Unset previous primary address if needed
            if ($isPrimary == 1) {
                Address::where('user_id', $userID)
                    ->where('primary_address', 1)
                    ->update(['primary_address' => 0]);
            }

            // Save new address
            $address = new Address();
            $address->user_id = $userID;
            $address->country = $request->country;
            $address->city = $request->city;
            $address->full_name = $request->full_name;
            $address->country_code_primary = $request->country_code_primary;
            $address->primary_number = $request->primary_number;
            $address->country_code_secondary = $request->country_code_secondary;
            $address->secondary_number = $request->secondary_number;
            $address->street_address = $request->street_address;
            $address->pincode = $request->pincode;
            $address->preference = $preference;
            $address->primary_address = $isPrimary;
            $address->save();

            DB::commit();
            return ResponseHelper::send(200, __('api.success_address_added'));
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::send(500, __('api.error_something_went_wrong'), ['error' => $e->getMessage()]);
        }
    }

    // Address list completed
    public function addressList(Request $request)
    {
        $user = $request->user();

        return ResponseHelper::send(200, __('api.success_address_list'), $this->get_address_list($user->id));
    }

    // Add address completed
    public function editAddress(Request $request)
    {
        // Validate request input
        if ($this->directValidation([
            'address_id' => ['required', 'integer'],
        ]));

        $user = $request->user();
        $address_id = $request->address_id;

        return ResponseHelper::send(200, __('api.success_get_address'), $this->get_address($user->id,$address_id));
    }

    // Update address (condition check pending)
    public function updateAddress(Request $request)
    {
        // Validate request input
        if ($this->directValidation([
            'address_id' => ['required'],
            'country' => ['string'],
            'city' => ['string'],
            'full_name' => ['required', 'string'],
            'country_code_primary' => ['required', 'max:10'],
            'primary_number' => ['required', 'numeric'],
           // 'country_code_secondary' => ['max:10'],
           // 'secondary_number' => ['numeric'],
            'street_address' => ['required', 'string'],
            'pincode' => ['string'],
            'preference' => ['required', 'string'],
            'primary_address' => ['nullable', 'numeric'],
        ]));

        $user = $request->user();
        $userID = $user->id;
        $address_id = $request->address_id;
        $preference = strtolower($request->preference);
        $isPrimary = $request->primary_address ?? 0;

        // Begin DB transaction
        DB::beginTransaction();

        try {
            if ($preference === 'home') {
                $duplicateHome = Address::where('user_id', $userID)
                    ->where('preference', 'home')
                    ->where('id', '!=', $address_id)
                    ->first();

                if ($duplicateHome) {
                    return ResponseHelper::send(412, __('api.error_preference_already_exist'));
                }
            }

            // If this is to be marked as primary, unset all others
            if ($isPrimary == 1) {
                Address::where('user_id', $userID)
                    ->where('id', '!=', $address_id)
                    ->where('primary_address', 1)
                    ->update(['primary_address' => 0]);
            }

            // Update the address
            $address = Address::findOrFail($address_id);
            $address->user_id = $userID;
            $address->country = $request->country;
            $address->city = $request->city;
            $address->full_name = $request->full_name;
            $address->country_code_primary = $request->country_code_primary;
            $address->primary_number = $request->primary_number;
            $address->country_code_secondary = $request->country_code_secondary;
            $address->secondary_number = $request->secondary_number;
            $address->street_address = $request->street_address;
            $address->pincode = $request->pincode;
            $address->preference = $preference;
            $address->primary_address = $isPrimary;
            $address->save();

            DB::commit();
            return ResponseHelper::send(200, __('api.success_address_updated'));
        } catch(\Exception $e) {
            DB::rollBack();
            return ResponseHelper::send(500, __('api.error_something_went_wrong'), ['error' => $e->getMessage()]);
        }
    }

    // Delete address completed
    public function deleteAddress(Request $request)
    {
        // Validate request input
        if ($this->directValidation([
            'address_id' => ['required'],
        ]));

        $user = $request->user();
        $address_id = $request->address_id;

        // Delete record
        $address = Address::findOrFail($address_id);
        $address->delete();

        return ResponseHelper::send(200, __('api.success_address_delete'));
    }

    // Make address primary
    public function makeAddressPrimary(Request $request)
    {
        // Validate
        $this->directValidation([
            'address_id' => ['required', 'exists:addresses,id'],
        ]);

        $user = $request->user();
        $userID = $user->id;
        $addressID = $request->address_id;

        try {
            DB::beginTransaction();

            // Check if the address belongs to the user
            $address = Address::where('id', $addressID)
                ->where('user_id', $userID)
                ->first();

            if (!$address) {
                return ResponseHelper::send(412, __('api.error_address_not_found'));
            }

            // 1. Unset primary from all user's addresses
            Address::where('user_id', $userID)
                ->update(['primary_address' => 0]);

            // 2. Set selected address as primary
            $address->primary_address = 1;
            $address->save();

            DB::commit();

            return ResponseHelper::send(200, __('api.success_primary_address_updated'), $address);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::send(500, __('api.error_something_went_wrong'), [
                'error' => $e->getMessage()
            ]);
        }
    }
}
