@php
    $isEdit = isset($data) && !empty($data);
@endphp

<div class="row mb-3">
    <div class="col-md-4">
        <label for="first_name" class="col-sm-3 col-form-label">
            <span class="text-danger">*</span>First Name
        </label>
        <input class="form-control" type="text" id="first_name" name="first_name" value="{{@$data->first_name}}" placeholder="Please enter first name">
    </div>
</div>

{{-- <div class="row mb-3">
    <div class="col-md-4">
        <label for="first_name" class="form-label">
            <span class="text-danger">*</span> First Name
        </label>
        <input class="form-control" type="text" id="first_name" name="first_name" value="{{ old('first_name', $data->first_name ?? '') }}" placeholder="Please enter first name" required>
    </div>
</div> --}}

<div class="row mb-3">
    <div class="col-md-4">
        <label for="last_name" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Last Name</label>
        <input class="form-control" type="text" id="last_name" name="last_name" value="{{@$data->last_name}}" placeholder="Please enter last name">
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label for="email" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Email</label>
        <input type="email" class="form-control" id="email" name="email" value="{{@$data->email}}" placeholder="Please enter email">
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label for="password" class="col-sm-3 col-form-label"><span class="text-danger">*</span>Password</label>
        <input class="form-control" type="password" id="password" name="password" value="" placeholder="Please enter password">
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label for="plan" class="col-form-label"><span class="text-danger">*</span>Plan</label>
        <select class="form-control" id="plan" name="plan">
            <option value="" disabled selected>-- Please select plan --</option>
            <option value="1" {{ old('plan', $data->user_type ?? '') == 1 ? 'selected' : '' }}>
                Free Plan
            </option>
            <option value="2" {{ old('plan', $data->user_type ?? '') == 2 ? 'selected' : '' }}>
                Community Plan
            </option>
            <option value="3" {{ old('plan', $data->user_type ?? '') == 3 ? 'selected' : '' }}>
                Business Plan
            </option>
        </select>
    </div>
</div>

<div class="row mb-3">
    @foreach ($grouped as $module => $permissions)
        <div class="col-md-4">
            <strong>{{ ucfirst($module) }} Module</strong><br>
            @foreach ($permissions as $permission)
                <label>
                    <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                    {{ in_array($permission->name, $userPermissions) ? 'checked' : '' }}>
                    {{ ucfirst(str_replace($module . '.', '', $permission->name)) }}
                </label><br>
            @endforeach
        </div>
    @endforeach
</div>
