<div class="row mb-3">
    <div class="col-md-4">
        <label for="name" class="col-form-label"><span class="text-danger">*</span>Name:</label>
        <input class="form-control" type="text" id="name" name="name" value="{{@$data->name}}" placeholder="Please enter interest name">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="image" class="col-form-label"><span class="text-danger">*</span>Image:</label>
        <input class="form-control" type="file" id="image" name="image" placeholder="Please select image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        @if (!empty($data->image))
            <img src="{{ url($data->image) }}" alt="Interest Image"
                style="width: 100px; height: 100px; object-fit: cover; border: 1px solid #ddd; padding: 2px;">
        @else
            <img src="{{ url('uploads/gift_images/No_image_1.png') }}" alt="Interest Image"
                style="width: 100px; height: 100px; object-fit: cover; border: 1px solid #ddd; padding: 2px;">
        @endif
    </div>
</div>
