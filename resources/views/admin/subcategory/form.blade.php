<div class="row mb-3">
    <div class="col-md-4">
        <label for="category_id" class="col-form-label"><span class="text-danger">*</span>Category</label>
        <select class="form-control" id="category_id" name="category_id">
            <option value="">-- Please select category --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" {{ @$data->category_id == $category->id ? 'selected' : '' }}>
                    {{ $category->category_name }}
                </option>
            @endforeach
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="subcategory_name" class="col-form-label"><span class="text-danger">*</span>Sub Category Name:</label>
        <input class="form-control" type="text" id="subcategory_name" name="subcategory_name" value="{{@$data->subcategory_name}}" placeholder="Please enter subcategory name">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="subcategory_image" class="col-form-label"><span class="text-danger">*</span>Sub Category Image:</label>
        <input class="form-control" type="file" id="subcategory_image" name="subcategory_image" placeholder="Please select subcategory image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        @if (!empty($data->subcategory_image))
            <img src="{{ url($data->subcategory_image) }}" alt="Sub Category Image" class="subcategory-image common-img-class">
        @else
            <img src="{{ url('uploads/default/no_user_image.png') }}" alt="Sub Category Image" class="subcategory-image common-img-class">
        @endif
    </div>
</div>
