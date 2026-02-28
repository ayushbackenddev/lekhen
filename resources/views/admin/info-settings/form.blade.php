

<div class="row mb-3">
    <div class="col-md-12">
        <label for="info_icon" class="col-form-label"><span class="text-danger">*</span>Info Icon:</label>
        <input class="form-control" type="file" id="info_icon" name="info_icon" placeholder="Please select banner image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        @if (!empty($data->info_icon))
            <img src="{{ url($data->info_icon) }}" alt="Info Icon" class="info-image">
        @else
            <img src="{{ url('uploads/default/no_user_image.png') }}" alt="Info Icon" class="info-image">
        @endif
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="title" class="col-form-label"><span class="text-danger">*</span>Title:</label>
        <input class="form-control" type="text" id="title" name="title" value="{{@$data->title}}" placeholder="Please enter Title">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="description" class="col-form-label"><span class="text-danger">*</span>Description:</label>
        <textarea class="form-control" type="text" id="description" name="description" placeholder="Please enter Title">{{@$data->description}}</textarea>
    </div>
</div>
{{-- <div class="row mb-3">
    <div class="col-md-4">
        <label for="type" class="col-form-label"><span class="text-danger">*</span>Type</label>
        <select class="form-control" id="type" name="type">
            <option value="">-- Please select type --</option>
            <option value="chat" {{ @$data->type == "chat" ? 'selected' : '' }}>Chat</option>
            <option value="auction" {{ @$data->type == "auction" ? 'selected' : '' }}>Auction</option>
            <option value="selling" {{ @$data->type == "selling" ? 'selected' : '' }}>Selling</option>
            <option value="donate" {{ @$data->type == "donate" ? 'selected' : '' }}>Donate</option>
            <option value="refer" {{ @$data->type == "refer" ? 'selected' : '' }}>Refer</option>
        </select>
    </div>
</div> --}}

<div class="row mb-3">
    <div class="col-md-4">
        <label class="col-form-label">
            <span class="text-danger">*</span> Type
        </label>

        @if(!empty($data) && !empty($data->id))
            {{-- EDIT MODE: show readonly --}}
            <input type="text"
                   class="form-control"
                   value="{{ ucfirst($data->type) }}"
                   readonly>

            <input type="hidden" name="type" value="{{ $data->type }}">
        @else
            {{-- ADD MODE: show selectable dropdown --}}
            <select class="form-control" id="type" name="type">
                <option value="">-- Please select type --</option>
                <option value="chat">Chat</option>
                <option value="auction">Auction</option>
                <option value="selling">Selling</option>
                <option value="donate">Donate</option>
                <option value="refer">Refer</option>
                <option value="explore">Explore</option>
            </select>
        @endif
    </div>
</div>
