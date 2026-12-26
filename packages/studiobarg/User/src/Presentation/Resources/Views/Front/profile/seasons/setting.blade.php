<!-- Setting Tab start -->
<div class="tab-pane height-100-p fade show active" id="setting" role="tabpanel">
    <div class="profile-setting">
        <form action="{{ route('profile.update') }}" method="post">
            @csrf
            <ul class="profile-edit-list row">
                <li class="weight-500 col-md-6">
                    <h4 class="text-blue h5 mb-20 text-right">
                        ویرایش اطلاعات شخصی پروفایل
                    </h4>
                    <div class="form-group">
                        <label>نام</label>
                        <x-input type="text" name="name" placeholder="نام کاربر" class="form-control form-control-lg"
                                 value=" {{ auth()->user()->name }}"/>
                    </div>
                    <div class="form-group">
                        <label>نام کاربری و آدرس پروفایل</label>
                        <x-input type="text" name="username" placeholder="نام کاربری"
                                 class="form-control form-control-lg" value=" {{ auth()->user()->username }}"/>
                    </div>
                    <div class="form-group">
                        <label>ایمیل</label>
                        <x-input name="email" type="text" placeholder="ایمیل" class="form-control form-control-lg"
                                 value=" {{ auth()->user()->email }}"/>
                    </div>
                    <div class="form-group">
                        <label>شماره موبایل</label>
                        <x-input name="mobile" type="text" placeholder="موبایل" class="form-control form-control-lg"
                                 value=" {{ auth()->user()->mobile }}"/>
                    </div>
                    <div class="form-group">
                        <label>رمز عبور</label>
                        <x-input name="password" type="password" placeholder="رمز عبور جدید"
                                 class="form-control form-control-lg"/>
                    </div>
                    @can(config('user.permissions.super_admin', 'super admin'))
                        <div class="form-group">
                            <label>شماره کارت</label>
                            <x-input name="card_number" type="text" placeholder="شماره کارت"
                                     class="form-control form-control-lg" value=" {{ auth()->user()->card_number }}"/>
                        </div>
                        <div class="form-group">
                            <label>شماره شبا</label>
                            <x-input name="shaba" type="text" placeholder="شماره شبا"
                                     class="form-control form-control-lg" value=" {{ auth()->user()->shaba }}"/>
                        </div>
                    @endcan
                    <div class="form-group">
                        <div class="custom-control custom-checkbox mb-5">
                            <input type="checkbox" class="custom-control-input" id="customCheck1-1">
                            <label class="custom-control-label weight-400" for="customCheck1-1">I agree to receive
                                notification
                                emails</label>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <input type="submit" class="btn btn-primary" value="Update Information">
                    </div>
                </li>
                <li class="weight-500 col-md-6">
                    <h4 class="text-blue h5 mb-20 text-right">
                        ویرایش شبکه های اجتماعی کاربر
                    </h4>
                    <div class="form-group">
                        <label>Facebook URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Twitter URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Linkedin URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Instagram URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Dribbble URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Dropbox URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Google-plus URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Pinterest URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Skype URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group">
                        <label>Vine URL:</label>
                        <input class="form-control form-control-lg" type="text" placeholder="Paste your link here">
                    </div>
                    <div class="form-group mb-0">
                        <input type="submit" class="btn btn-primary" value="Save &amp; Update">
                    </div>
                </li>
            </ul>
        </form>
    </div>
</div>
<!-- Setting Tab End -->


