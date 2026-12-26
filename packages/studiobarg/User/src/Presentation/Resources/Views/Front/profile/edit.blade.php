@extends(config('user.admin_layout', 'Dashboard::master'))
@section('title', 'Profile')
@section('content')
    <div class="min-height-200px">
        <div class="page-header">
            <div class="row">
                <div class="col-md-12 col-sm-12">
                    <div class="title">
                        <h4>Profile</h4>
                    </div>
                    <nav aria-label="breadcrumb" role="navigation">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ \Illuminate\Support\Facades\Route::has('user.panel.dashboard') ? route('user.panel.dashboard') : url('/') }}">Home</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">
                                Profile
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-12 mb-30">
                <div class="pd-20 card-box height-100-p">
                    <div class="profile-photo">
                        <a href="modal" data-toggle="modal" data-target="#modal" class="edit-avatar"><i
                                class="fa fa-pencil"></i></a>
                        <img class="avatar-photo" src="{{ auth()->user()->getFirstMediaUrl('avatar','preview') }}"
                             alt=""/>
                        <div class="modal fade" id="modal" tabindex="-1" role="dialog" aria-labelledby="modalLabel"
                             aria-hidden="true" style="display: none;">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-body pd-5">
                                        <form id="upload-profile-form" action="{{ route('profile.upload') }}"
                                              method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <div class="img-container">
                                                <img class="avatar-photo"
                                                     id="preview-image"
                                                     src="{{ auth()->user()->getFirstMediaUrl('avatar', 'preview') }}"
                                                     alt=""/>
                                            </div>
                                            <input type="file" id="profile-photo" name="profile_photo"
                                                   class="form-control mt-3">
                                        </form>
                                    </div>
                                    <div class="modal-footer">
                                        <input type="submit" value="Update" class="btn btn-primary">
                                        <button type="button" class="btn btn-default" data-dismiss="modal">
                                            Close
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <h5 class="text-center h5 mb-0"> {{ auth()->user()->name }}</h5>
                    <p class="text-center text-muted font-14">
                       @if(auth()->user()->headline)
                            {{ auth()->user()->headline }}
                       @endif
                    </p>
                    <div class="profile-info text-right">
                        <h5 class="mb-20 h5 text-blue text-center">Contact Information</h5>
                        <ul>
                            <li>
                                <span>Email Address:</span>
                                {{ auth()->user()->email }}
                            </li>
                            <li>
                                <span>Phone Number:</span>
                                {{ auth()->user()->mobile }}
                            </li>
                            <li>
                                <span>Country:</span>
                                America
                            </li>
                            <li>
                                <span>Address:</span>
                                1807 Holden Street<br>
                                San Diego, CA 92115
                            </li>
                        </ul>
                    </div>
                    <div class="profile-social">
                        <h5 class="mb-20 h5 text-blue text-center">Social Links</h5>
                        <ul class="clearfix">
                            <li>
                                <a href="#" class="btn" data-bgcolor="#3b5998" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(59, 89, 152);"><i
                                        class="fa fa-facebook"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#1da1f2" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(29, 161, 242);"><i
                                        class="fa fa-twitter"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#007bb5" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(0, 123, 181);"><i
                                        class="fa fa-linkedin"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#f46f30" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(244, 111, 48);"><i
                                        class="fa fa-instagram"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#c32361" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(195, 35, 97);"><i
                                        class="fa fa-dribbble"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#3d464d" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(61, 70, 77);"><i
                                        class="fa fa-dropbox"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#db4437" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(219, 68, 55);"><i
                                        class="fa fa-google-plus"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#bd081c" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(189, 8, 28);"><i
                                        class="fa fa-pinterest-p"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#00aff0" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(0, 175, 240);"><i
                                        class="fa fa-skype"></i></a>
                            </li>
                            <li>
                                <a href="#" class="btn" data-bgcolor="#00b489" data-color="#ffffff"
                                   style="color: rgb(255, 255, 255); background-color: rgb(0, 180, 137);"><i
                                        class="fa fa-vine"></i></a>
                            </li>
                        </ul>
                    </div>
                    <div class="profile-skills text-right">
                        <h5 class="mb-20 h5 text-blue text-center">Key Skills</h5>
                        <h6 class="mb-5 font-14">HTML</h6>
                        <div class="progress mb-20" style="height: 6px">
                            <div class="progress-bar" role="progressbar" style="width: 90%" aria-valuenow="0"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <h6 class="mb-5 font-14">Css</h6>
                        <div class="progress mb-20" style="height: 6px">
                            <div class="progress-bar" role="progressbar" style="width: 70%" aria-valuenow="0"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <h6 class="mb-5 font-14">jQuery</h6>
                        <div class="progress mb-20" style="height: 6px">
                            <div class="progress-bar" role="progressbar" style="width: 60%" aria-valuenow="0"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <h6 class="mb-5 font-14">Bootstrap</h6>
                        <div class="progress mb-20" style="height: 6px">
                            <div class="progress-bar" role="progressbar" style="width: 80%" aria-valuenow="0"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-8 col-lg-8 col-md-8 col-sm-12 mb-30">
                <div class="card-box height-100-p overflow-hidden">
                    <div class="profile-tab height-100-p">
                        <div class="tab height-100-p">
                            <ul class="nav nav-tabs customtab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#timeline"
                                       role="tab">Timeline</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tasks" role="tab">Tasks</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#setting" role="tab">Settings</a>
                                </li>
                            </ul>
                            <div class="tab-content">
                                <!-- Timeline Tab start -->
                                @if(View::exists('User::Front.profile.seasons.timeline'))
                                    @include('User::Front.profile.seasons.timeline')
                                @endif
                                <!-- Timeline Tab End -->
                                <!-- Tasks Tab start -->
                                @if(View::exists('User::Front.profile.seasons.task'))
                                    @include('User::Front.profile.seasons.task')
                                @endif
                                <!-- Tasks Tab End -->
                                @if(View::exists('User::Front.profile.seasons.setting'))
                                    @include('User::Front.profile.seasons.setting')
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('js')
    <script>
        $(document).ready(function () {
            $('#profile-photo').change(function () {
                var formData = new FormData($('#upload-profile-form')[0]);

                $.ajax({
                    url: "{{ route('profile.upload') }}",
                    type: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        alert(response.message);

                        // نمایش عکس جدید بدون رفرش صفحه
                        $('.avatar-photo').attr('src', response.image_url);
                    },
                    error: function (xhr) {
                        alert("مشکلی در آپلود تصویر وجود دارد.");
                    }
                });
            });
        });
    </script>
@endpush


