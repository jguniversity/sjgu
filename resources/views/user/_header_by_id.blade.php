<!-- Header -->
<div class="row">
    <div class="col-12">
        <div class="card mb-4">
            <div class="user-profile-header-banner">
                <img src="{{asset('assets/img/jgu.jpg')}}" class="rounded-top" width="100%" height="250px"
                    style="object-fit: cover;">
            </div>
            <div class="user-profile-header d-flex flex-column flex-sm-row text-sm-start text-center mb-4">
                <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                    <img src="{{ $data->image() }}" class="d-block h-auto ms-0 ms-sm-4 rounded user-profile-img"
                        width="100px">
                </div>
                <div class="flex-grow-1 mt-4">
                    <div
                        class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-4 flex-md-row flex-column gap-4">
                        <div class="user-profile-info">
                            <h4>{{ $data->name_with_title }}</h4>
                            <ul
                                class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-2">
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-id-card'></i> {{ $data->username }}
                                </li>
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-mail-send'></i> 
                                        @if(auth()->user()->hasRole('GS') && auth()->user()->roles->count() === 1)
                                            {{ $data->email
                                                ? substr($data->email, 0, 1)
                                                    . str_repeat('*', max(0, strpos($data->email, '@') - 2))
                                                    . substr($data->email, strpos($data->email, '@') - 1, 1)
                                                    . substr($data->email, strpos($data->email, '@'))
                                                : 'Belum dicantumkan'
                                            }}
                                        @else
                                            {{ $data->email ?? 'Belum dicantumkan' }}
                                        @endif
                                </li>
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-phone'></i> {{ $data->phone
    ? substr($data->phone, 0, 4) . str_repeat('*', max(0, strlen($data->phone) - 6)) . substr($data->phone, -2)
    : 'Belum dicantumkan' }}
                                </li>
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-briefcase'></i> {{ $data->job ? $data->job : 'Belum dicantumkan'}}
                                </li>
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-male-sign'></i> {{ $data->getJK() }}
                                </li>
                                <li class="list-inline-item fw-semibold">
                                    <i class='bx bx-user'></i> Umur ({{ $umur }})
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--/ Header -->
