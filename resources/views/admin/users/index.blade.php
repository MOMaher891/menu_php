@extends('layouts.admin')

@section('content')
<div x-data="{ 
    activeTab: 'staff', 
    userModal: false, 
    editUserModal: false, 
    editingUser: {}, 
    userPermissionsModal: false, 
    permissionUser: { id: null, name: '', permissions: [] }, 
    rolePermissionsModal: false, 
    permissionRole: { id: null, name: '', permissions: [] } 
}" class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 card-glass p-5 rounded-2xl border border-slate-800">
        <div>
            <h1 class="text-xl font-extrabold text-slate-100 flex items-center gap-2">
                👥 <span>{{ __('Staff & Roles Management') }}</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                {{ __('Manage restaurant staff accounts, assign operational roles, and enforce RBAC security permissions.') }}
            </p>
        </div>

        <button @click="userModal = true" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
            ✨ <span>{{ __('Add New Staff Member') }}</span>
        </button>
    </div>

    <!-- Tab Nav -->
    <div class="flex border-b border-slate-800 gap-4 mb-4">
        <button 
            @click="activeTab = 'staff'" 
            :class="activeTab === 'staff' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            👥 <span>{{ __('Staff Members') }}</span>
        </button>
        <button 
            @click="activeTab = 'roles'" 
            :class="activeTab === 'roles' ? 'text-amber-400 border-amber-500 border-b-2 font-bold' : 'text-slate-400 hover:text-slate-200'"
            class="pb-2 text-xs font-bold transition-all px-2 focus:outline-none flex items-center gap-1.5"
        >
            🔐 <span>{{ __('Operational Roles') }}</span>
        </button>
    </div>

    <!-- Staff Members Tab Content -->
    <div x-show="activeTab === 'staff'" class="space-y-6">
        <!-- Users Table Grid -->
        <div class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs text-slate-300">
                    <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                        <tr>
                            <th class="p-4 text-start">{{ __('# ID') }}</th>
                            <th class="p-4 text-start">{{ __('Name') }}</th>
                            <th class="p-4 text-start">{{ __('Email') }}</th>
                            <th class="p-4 text-start">{{ __('Role & Access Level') }}</th>
                            <th class="p-4 text-start">{{ __('Direct Overrides') }}</th>
                            <th class="p-4 text-start">{{ __('Joined Date') }}</th>
                            <th class="p-4 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($users as $user)
                            <tr class="hover:bg-slate-900/40 transition-colors">
                                <td class="p-4 font-mono text-amber-400 font-bold">#{{ $user->id }}</td>
                                <td class="p-4 font-bold text-slate-100 flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-xs font-bold text-amber-400">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <span>{{ $user->name }}</span>
                                </td>
                                <td class="p-4 font-mono text-slate-300">{{ $user->email }}</td>
                                <td class="p-4">
                                    @if($user->role === 'admin')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-purple-500/20 text-purple-300 border border-purple-500/30 uppercase">
                                            👑 {{ __('Super Admin') }}
                                        </span>
                                    @elseif($user->role === 'manager')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-blue-500/20 text-blue-300 border border-blue-500/30 uppercase">
                                            🏢 {{ __('Branch Manager') }}
                                        </span>
                                    @elseif($user->role === 'cashier')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase">
                                            💻 {{ __('Cashier') }}
                                        </span>
                                    @elseif($user->role === 'kitchen')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase">
                                            👨‍🍳 {{ __('Kitchen Chef') }}
                                        </span>
                                    @elseif($user->role === 'captain')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 uppercase">
                                            🍽️ {{ __('Waiter / Captain') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-800 text-slate-300 border border-slate-700">
                                            {{ $user->role }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @if($user->role === 'admin')
                                        <span class="text-slate-500 italic text-[11px]">{{ __('Full Access') }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-mono font-bold text-slate-300">
                                            {{ $user->permissions->count() }} {{ __('Overrides') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-slate-400 text-[11px]">{{ $user->created_at ? $user->created_at->format('Y-m-d H:i') : '-' }}</td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($user->role !== 'admin')
                                            <button 
                                                @click="permissionUser = { id: {{ $user->id }}, name: '{{ addslashes($user->name) }}', permissions: {{ json_encode($user->permissions->pluck('id')) }} }; userPermissionsModal = true"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-400 font-semibold text-xs transition-all border border-indigo-500/30"
                                            >
                                                🛡️ {{ __('Overrides') }}
                                            </button>
                                        @endif

                                        <button 
                                            @click="editingUser = {{ json_encode($user) }}; editUserModal = true"
                                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 font-semibold text-xs transition-all border border-slate-700"
                                        >
                                            ✏️ {{ __('Edit') }}
                                        </button>
                                        @if(auth()->id() !== $user->id)
                                            <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure you want to delete this staff member?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 font-semibold text-xs transition-all border border-rose-500/30">
                                                    🗑️ {{ __('Delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500 italic">
                                    {{ __('No staff members found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Operational Roles Tab Content -->
    <div x-show="activeTab === 'roles'" class="card-glass rounded-2xl border border-slate-800 overflow-hidden shadow-xl" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase text-[10px] font-bold border-b border-slate-800">
                    <tr>
                        <th class="p-4 text-start">{{ __('Role Name') }}</th>
                        <th class="p-4 text-start">{{ __('Identifier (Slug)') }}</th>
                        <th class="p-4 text-start">{{ __('Permissions Assigned') }}</th>
                        <th class="p-4 text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($roles as $role)
                        <tr class="hover:bg-slate-900/40 transition-colors">
                            <td class="p-4 font-bold text-slate-100 flex items-center gap-2">
                                <div class="w-2 h-2 rounded-full @if($role->slug === 'admin') bg-purple-500 @elseif($role->slug === 'manager') bg-blue-500 @elseif($role->slug === 'cashier') bg-emerald-500 @elseif($role->slug === 'kitchen') bg-amber-500 @else bg-cyan-500 @endif"></div>
                                <span>{{ $role->name }}</span>
                            </td>
                            <td class="p-4 font-mono text-amber-400 font-bold">{{ $role->slug }}</td>
                            <td class="p-4 text-slate-400">
                                @if($role->slug === 'admin')
                                    <span class="text-purple-400 font-semibold text-[11px]">{{ __('Full Control (Bypasses all checks)') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-mono font-bold text-slate-300">
                                        {{ $role->permissions->count() }} / {{ $permissionsByModule->flatten()->count() }} {{ __('Permissions') }}
                                    </span>
                                @endif
                            </td>
                            <td class="p-4 text-center">
                                @if($role->slug === 'admin')
                                    <span class="text-slate-500 text-xs italic">{{ __('System Admin') }}</span>
                                @else
                                    <button 
                                        @click="permissionRole = { id: {{ $role->id }}, name: '{{ addslashes($role->name) }}', permissions: {{ json_encode($role->permissions->pluck('id')) }} }; rolePermissionsModal = true"
                                        class="px-3 py-1.5 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 font-bold text-xs transition-all border border-amber-500/30 flex items-center gap-1 mx-auto"
                                    >
                                        🔑 <span>{{ __('Manage Permissions') }}</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create User Modal -->
    <div x-show="userModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;" x-cloak>
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="userModal = false">
            <h3 class="text-base font-extrabold text-slate-100 mb-4 flex items-center gap-2">
                👤 <span>{{ __('Add New Staff Member') }}</span>
            </h3>
            
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Full Name') }}</label>
                    <input type="text" name="name" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Email Address') }}</label>
                    <input type="email" name="email" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Password') }}</label>
                    <input type="password" name="password" required minlength="6" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Role & Access Permission') }}</label>
                    <select name="role" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                        <option value="admin">👑 {{ __('Super Admin (Full Control)') }}</option>
                        <option value="manager">🏢 {{ __('Branch Manager (Full Access)') }}</option>
                        <option value="cashier">💻 {{ __('Cashier (POS, Shifts, Tables)') }}</option>
                        <option value="kitchen">👨‍🍳 {{ __('Kitchen Chef (KDS Only)') }}</option>
                        <option value="captain">🍽️ {{ __('Waiter / Captain (POS & Tables)') }}</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" @click="userModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold hover:bg-slate-700">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold shadow-lg shadow-amber-500/20">
                        ⚡ {{ __('Create Account') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div x-show="editUserModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;" x-cloak>
        <div class="card-glass w-full max-w-md p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="editUserModal = false">
            <h3 class="text-base font-extrabold text-slate-100 mb-4 flex items-center gap-2">
                ✏️ <span>{{ __('Edit Staff Member') }}</span>
            </h3>
            
            <form :action="'/admin/users/' + editingUser.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Full Name') }}</label>
                    <input type="text" name="name" x-model="editingUser.name" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Email Address') }}</label>
                    <input type="email" name="email" x-model="editingUser.email" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('New Password (leave blank to keep current)') }}</label>
                    <input type="password" name="password" minlength="6" placeholder="••••••••" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">{{ __('Role & Access Permission') }}</label>
                    <select name="role" x-model="editingUser.role" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2 text-xs text-slate-100 focus:border-amber-500 focus:outline-none">
                        <option value="admin">👑 {{ __('Super Admin (Full Control)') }}</option>
                        <option value="manager">🏢 {{ __('Branch Manager (Full Access)') }}</option>
                        <option value="cashier">💻 {{ __('Cashier (POS, Shifts, Tables)') }}</option>
                        <option value="kitchen">👨‍🍳 {{ __('Kitchen Chef (KDS Only)') }}</option>
                        <option value="captain">🍽️ {{ __('Waiter / Captain (POS & Tables)') }}</option>
                    </select>
                </div>

                <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" @click="editUserModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold hover:bg-slate-700">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold shadow-lg shadow-amber-500/20">
                        💾 {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Role Permissions Modal -->
    <div x-show="rolePermissionsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;" x-cloak>
        <div class="card-glass w-full max-w-4xl max-h-[85vh] overflow-y-auto p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="rolePermissionsModal = false">
            <h3 class="text-base font-extrabold text-slate-100 mb-4 flex items-center gap-2">
                🔑 <span x-text="'{{ __('Manage Permissions for') }} ' + permissionRole.name"></span>
            </h3>
            
            <form :action="'/admin/roles/' + permissionRole.id + '/permissions'" method="POST" class="space-y-6">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($permissionsByModule as $module => $modulePermissions)
                        <div class="bg-slate-900/60 p-4 rounded-xl border border-slate-800/80">
                            <h4 class="text-xs font-bold text-amber-400 mb-3 uppercase tracking-wider pb-1 border-b border-slate-800">{{ __($module) }}</h4>
                            <div class="space-y-2">
                                @foreach($modulePermissions as $perm)
                                    <label class="flex items-start gap-2.5 text-xs text-slate-300 hover:text-slate-100 cursor-pointer">
                                        <input 
                                            type="checkbox" 
                                            name="permissions[]" 
                                            value="{{ $perm->id }}"
                                            :checked="permissionRole.permissions.includes({{ $perm->id }})"
                                            class="mt-0.5 rounded border-slate-700 bg-slate-900 text-amber-500 focus:ring-amber-500"
                                        >
                                        <div>
                                            <div class="font-semibold">{{ __($perm->name) }}</div>
                                            <div class="text-[10px] text-slate-500 font-mono">{{ $perm->slug }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" @click="rolePermissionsModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold hover:bg-slate-700">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold shadow-lg shadow-amber-500/20">
                        💾 {{ __('Save Role Permissions') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Custom Permissions Modal -->
    <div x-show="userPermissionsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" style="display: none;" x-cloak>
        <div class="card-glass w-full max-w-4xl max-h-[85vh] overflow-y-auto p-6 rounded-2xl border border-slate-700 shadow-2xl relative" @click.outside="userPermissionsModal = false">
            <h3 class="text-base font-extrabold text-slate-100 mb-4 flex items-center gap-2">
                🛡️ <span x-text="'{{ __('Direct Permission Overrides for') }} ' + permissionUser.name"></span>
            </h3>
            <p class="text-[11px] text-slate-400 mb-4 font-semibold">
                {{ __('Define specific permissions that are directly assigned to this user, regardless of their role settings.') }}
            </p>
            
            <form :action="'/admin/users/' + permissionUser.id + '/permissions'" method="POST" class="space-y-6">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($permissionsByModule as $module => $modulePermissions)
                        <div class="bg-slate-900/60 p-4 rounded-xl border border-slate-800/80">
                            <h4 class="text-xs font-bold text-indigo-400 mb-3 uppercase tracking-wider pb-1 border-b border-slate-800">{{ __($module) }}</h4>
                            <div class="space-y-2">
                                @foreach($modulePermissions as $perm)
                                    <label class="flex items-start gap-2.5 text-xs text-slate-300 hover:text-slate-100 cursor-pointer">
                                        <input 
                                            type="checkbox" 
                                            name="permissions[]" 
                                            value="{{ $perm->id }}"
                                            :checked="permissionUser.permissions.includes({{ $perm->id }})"
                                            class="mt-0.5 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500"
                                        >
                                        <div>
                                            <div class="font-semibold">{{ __($perm->name) }}</div>
                                            <div class="text-[10px] text-slate-500 font-mono">{{ $perm->slug }}</div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-2">
                    <button type="button" @click="userPermissionsModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-bold hover:bg-slate-700">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white text-xs font-bold shadow-lg shadow-indigo-500/20">
                        💾 {{ __('Save User Overrides') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
