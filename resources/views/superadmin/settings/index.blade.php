@extends('layouts.superadmin')

@section('title', 'System Settings')
@section('page-title', 'System Branding & Configuration')

@section('content')
<div class="row g-4" id="systemSettingsRoot">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-sliders text-primary me-1"></i> Application Identity & Logo
            </div>
            <div class="card-body">
                <form id="ajaxSystemSettingsForm" method="POST" action="{{ route('superadmin.settings.update') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">System / LMS Application Name</label>
                        <input type="text"
                               name="system_name"
                               id="systemNameInput"
                               value="{{ $setting->system_name }}"
                               class="form-control"
                               placeholder="e.g., Bread & Pastry Production LMS"
                               required>
                        <div class="form-text small">Displayed on the Login screen, Registration screen, Sidebar headers, and exported PDF reports.</div>
                    </div>

                    <div class="mb-4 p-3 bg-light rounded border">
                        <label class="form-label small fw-semibold mb-2">System Logo</label>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="bg-white border rounded p-2 d-flex align-items-center justify-content-center" style="width: 84px; height: 84px;">
                                <img id="systemLogoPreview"
                                     src="{{ $setting->logo_url ?? 'https://ui-avatars.com/api/?name=BP&background=8b4e24&color=fff&size=128' }}"
                                     alt="System Logo"
                                     class="img-fluid rounded"
                                     style="max-height: 68px;">
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" name="logo_file" id="systemLogoInput" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="form-control form-control-sm mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeSystemLogoCheck">
                                    <label class="form-check-label small text-danger" for="removeSystemLogoCheck">
                                        Remove custom logo and revert to default icon
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save System Settings
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-eye-fill text-success me-1"></i> Live Sidebar Header Preview
            </div>
            <div class="card-body">
                <div class="bg-dark text-white rounded p-3 d-flex align-items-center gap-3 shadow-sm">
                    <img id="liveBrandPreviewLogo"
                         src="{{ $setting->logo_url ?? 'https://ui-avatars.com/api/?name=BP&background=8b4e24&color=fff&size=128' }}"
                         alt="Logo"
                         class="rounded bg-white p-1"
                         style="width: 42px; height: 42px; object-fit: contain;">
                    <div>
                        <div id="liveBrandPreviewName" class="fw-bold small">{{ $setting->system_name }}</div>
                        <div class="text-white-50" style="font-size: 0.72rem;">TESDA NC II Learning Portal</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection