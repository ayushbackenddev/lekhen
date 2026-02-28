<div class="row mb-3">
    <div class="col-md-6">
        <label for="name" class="col-form-label"><span class="text-danger">*</span>Subscription Name:</label>
        <input class="form-control" type="text" id="name" name="name" value="{{@$data->name}}" placeholder="Please enter subscription name">
    </div>
    <div class="col-md-6">
        <label for="price" class="col-form-label"><span class="text-danger">*</span>Subscription Price:</label>
        <input class="form-control" type="numeric" id="price" name="price" value="{{@$data->price}}" placeholder="Please enter subscription price">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="period_of_time" class="col-form-label"><span class="text-danger">*</span>Subscription Period:</label>
        <input class="form-control" type="numeric" id="period_of_time" name="period_of_time" value="{{@$data->period_of_time}}" placeholder="Please enter subscription period">
    </div>
    <div class="col-md-6">
        <label for="plan_type" class="col-form-label"><span class="text-danger">*</span>Subscription Plan Type:</label>
        <input class="form-control" type="text" id="plan_type" name="plan_type" value="{{@$data->plan_type}}" placeholder="Please enter subscription plan type">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="content" class="col-form-label"><span class="text-danger">*</span>Subscription Detail:</label>
        <textarea class="form-control" id="content" name="detail" placeholder="Please enter subscription detail">{{@$data->details}}</textarea>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="image" class="col-form-label"><span class="text-danger">*</span>Subscription Image:</label>
        <input class="form-control" type="file" id="image" name="image" placeholder="Please select subscription image">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        @if (!empty($data->image))
            <img src="{{ url($data->image) }}" alt="Subscription Image" class="subscription-image common-img-class">
        @else
            <img src="{{ url('uploads/default/no_user_image.png') }}" alt="Subscription Image" class="subscription-image common-img-class">
        @endif
    </div>
</div>
