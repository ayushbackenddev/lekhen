<div class="row mb-3">
    <div class="col-md-4">
        <label for="category_name" class="col-form-label"><span class="text-danger">*</span>Category Name:</label>
        <input class="form-control" type="text" id="category_name" name="category_name" value="{{@$data->category_name}}" placeholder="Please enter category name">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="category_image" class="col-form-label"><span class="text-danger">*</span>Category Image:</label>
        <input class="form-control" type="file" id="category_image" name="category_image" placeholder="Please select category image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        @if (!empty($data->category_image))
            <img src="{{ url($data->category_image) }}" alt="Category Image" class="category-image common-img-class">
        @else
            <img src="{{ url('uploads/default/no_user_image.png') }}" alt="Category Image" class="category-image common-img-class">
        @endif
    </div>
</div>
