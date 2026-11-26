<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>2FA Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $u)
                @php $isSelf = (string) $u->account_id === (string) auth()->id(); @endphp
                <tr>
                    <td class="fw-bold text-dark">
                        {{ $u->name }}
                        @if ($isSelf)
                            <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">You</span>
                        @endif
                    </td>
                    <td>{{ '@' . $u->username }}</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @php
                            $roleColor = match($u->role) {
                                'superadmin' => 'bg-danger',
                                'admin' => 'bg-primary',
                                'teacher' => 'bg-warning text-dark',
                                default => 'bg-info text-dark',
                            };
                        @endphp
                        <span class="badge {{ $roleColor }} text-uppercase">{{ $u->role }}</span>
                    </td>
                    <td>
                        @if ($u->two_factor_enabled)
                            <span class="badge bg-success"><i class="bi bi-shield-lock-fill me-1"></i> Enabled</span>
                        @else
                            <span class="badge bg-light text-muted border">Off</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            @if ($isSuperadmin && $u->two_factor_enabled)
                                <form method="POST" action="{{ route('superadmin.users.reset2fa', $u->account_id) }}" class="ajax-user-reset-2fa">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm" title="Reset 2FA">
                                        <i class="bi bi-shield-slash"></i> Reset 2FA
                                    </button>
                                </form>
                            @endif

                            <button type="button"
                                    class="btn btn-outline-primary btn-sm edit-user-btn"
                                    data-update-url="{{ $isSuperadmin ? route('superadmin.users.update', $u->account_id) : route('admin.users.update', $u->account_id) }}"
                                    data-is-self="{{ $isSelf ? '1' : '0' }}"
                                    data-name="{{ $u->name }}"
                                    data-username="{{ $u->username }}"
                                    data-email="{{ $u->email }}"
                                    data-role="{{ $u->role }}">
                                <i class="bi bi-pencil-square"></i>
                            </button>

                            @if (! $isSelf)
                                <form method="POST" action="{{ $isSuperadmin ? route('superadmin.users.destroy', $u->account_id) : route('admin.users.destroy', $u->account_id) }}" class="ajax-user-delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No user accounts found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>