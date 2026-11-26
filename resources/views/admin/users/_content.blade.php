<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end justify-content-between">
            <div class="col-md-5">
                <form id="userManagementFilterForm" data-url="{{ $isSuperadmin ? route('superadmin.users.index') : route('admin.users.index') }}" class="row g-2">
                    <div class="col-sm-7">
                        <label class="form-label small fw-semibold mb-1">Live Search User</label>
                        <input type="text" name="filter_search" id="userSearchInput" class="form-control form-control-sm" placeholder="Name, username, or email...">
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold mb-1">Filter Role</label>
                        <select name="filter_role" id="userRoleFilter" class="form-select form-select-sm">
                            <option value="">All Visible Roles</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            @if ($isSuperadmin)
                                <option value="admin">Admin</option>
                                <option value="superadmin">Superadmin</option>
                            @endif
                        </select>
                    </div>
                </form>
            </div>

            <div class="col-md-auto">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Create New User
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people-fill text-primary me-1"></i> {{ $isSuperadmin ? 'All System Accounts' : 'Students & Instructors' }}</span>
        <span id="usersCountBadge" class="badge bg-dark">{{ $users->count() }} Users</span>
    </div>
    <div id="usersTableContainer">
        @include('admin.users._table')
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="ajaxCreateUserForm" method="POST" action="{{ $isSuperadmin ? route('superadmin.users.store') : route('admin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" class="form-select" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        @if ($isSuperadmin)
                            <option value="admin">Admin</option>
                            <option value="superadmin">Superadmin</option>
                        @endif
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Initial Password (Min. 8 Characters)</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Account</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="ajaxEditUserForm" method="POST" action="" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="name" id="editUserName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" id="editUserUsername" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" id="editUserEmail" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" id="editUserRole" class="form-select" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        @if ($isSuperadmin)
                            <option value="admin">Admin</option>
                            <option value="superadmin">Superadmin</option>
                        @endif
                    </select>
                    <div id="selfRoleLockNote" class="form-text text-warning-emphasis small d-none">
                        <i class="bi bi-lock-fill me-1"></i> You cannot change your own role.
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">New Password <span class="text-muted fw-normal">(Leave blank to keep current)</span></label>
                    <input type="password" name="password" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>