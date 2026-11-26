<div class="row g-4" id="profileSettingsRoot">
    <!-- Left Column: Profile Info & Photo -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-person-badge text-primary me-1"></i> Account Details & Profile Photo
            </div>
            <div class="card-body">
                <form id="ajaxProfileInfoForm" method="POST" action="{{ route($rolePrefix . '.profile.updateInfo') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                        <img id="profileAvatarPreview"
                             src="{{ $user->avatar_path ? asset('storage/' . $user->avatar_path) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=8b4e24&color=fff&size=128' }}"
                             alt="Avatar"
                             class="rounded-circle border object-fit-cover"
                             style="width: 76px; height: 76px;">
                        <div class="flex-grow-1">
                            <label class="form-label small fw-semibold mb-1">Upload New Profile Photo</label>
                            <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                            <div class="form-text small">JPG, PNG, or WebP up to 4MB.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username</label>
                        <div class="input-group">
                            <span class="input-group-text">@</span>
                            <input type="text" name="username" value="{{ $user->username }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i> Save Profile Changes
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password Card -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-key-fill text-warning-emphasis me-1"></i> Change Password
            </div>
            <div class="card-body">
                <form id="ajaxProfilePasswordForm" method="POST" action="{{ route($rolePrefix . '.profile.updatePassword') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password (Min. 8 Characters)</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">
                        <i class="bi bi-shield-check me-1"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Microsoft Authenticator 2FA -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-microsoft text-info-emphasis me-1"></i> Microsoft Authenticator 2FA</span>
                <span id="twoFactorStatusBadge" class="badge {{ $user->two_factor_enabled ? 'bg-success' : 'bg-secondary' }}">
                    {{ $user->two_factor_enabled ? 'ENABLED' : 'DISABLED' }}
                </span>
            </div>

            <div class="card-body">
                <p class="text-muted small">
                    Protect your account with Time-Based One-Time Passwords (TOTP). Scan the QR code using the <strong>Microsoft Authenticator</strong> mobile app and verify the 6-digit code.
                </p>

                <!-- State A: Enabled -->
                <div id="twoFactorEnabledBox" class="{{ $user->two_factor_enabled ? '' : 'd-none' }}">
                    <div class="alert alert-success small">
                        <i class="bi bi-patch-check-fill me-1"></i>
                        <strong>Active:</strong> Two-Factor Authentication is protecting your sign-ins.
                    </div>
                    <button type="button" id="disableTwoFactorBtn" data-url="{{ route($rolePrefix . '.profile.2fa.disable') }}" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-shield-x me-1"></i> Disable 2FA
                    </button>
                </div>

                <!-- State B: Disabled / Setup Wizard -->
                <div id="twoFactorDisabledBox" class="{{ $user->two_factor_enabled ? 'd-none' : '' }}">
                    <button type="button" id="generateTwoFactorQrBtn" data-url="{{ route($rolePrefix . '.profile.2fa.setup') }}" class="btn btn-primary mb-3">
                        <i class="bi bi-qr-code-scan me-1"></i> Enable 2FA & Generate QR Code
                    </button>

                    <div id="twoFactorSetupArea" class="d-none border rounded p-3 bg-light">
                        <div class="text-center mb-3">
                            <div class="fw-semibold small mb-2">1. Scan this QR Code in Microsoft Authenticator</div>
                            <div id="twoFactorQrContainer" class="d-inline-block bg-white p-3 rounded border shadow-sm"></div>
                            <div class="mt-2 small text-muted">
                                Manual Setup Key: <code id="twoFactorManualSecret" class="fw-bold text-dark"></code>
                            </div>
                        </div>

                        <form id="ajaxConfirmTwoFactorForm" method="POST" action="{{ route($rolePrefix . '.profile.2fa.confirm') }}">
                            @csrf
                            <label class="form-label small fw-semibold">2. Enter the 6-Digit Code Shown in Your App</label>
                            <div class="input-group">
                                <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control text-center fw-bold" placeholder="123456" required>
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-lg me-1"></i> Verify & Activate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>