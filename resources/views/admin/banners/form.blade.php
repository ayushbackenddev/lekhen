<div class="row mb-3">
    <div class="col-md-4">
        <label for="url" class="col-form-label"><span class="text-danger">*</span>Banner URL:</label>
        <input class="form-control" type="text" id="url" name="url" value="{{@$data->url}}" placeholder="Please enter banner url">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="banner_image" class="col-form-label"><span class="text-danger">*</span>Banner Image:</label>
        <input class="form-control" type="file" id="banner_image" name="banner_image" placeholder="Please select banner image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        @if (!empty($data->banner_image))
            <img src="{{ url($data->banner_image) }}" alt="Banner Image" class="banner-image">
        @else
            <img src="{{ url('uploads/default/no_user_image.png') }}" alt="Banner Image" class="banner-image">
        @endif
    </div>
</div>
