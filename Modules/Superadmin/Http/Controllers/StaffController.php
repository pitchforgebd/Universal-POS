<?php

namespace Modules\Superadmin\Http\Controllers;

use App\User;
use App\Utils\SaasAccess;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Modules\Superadmin\Entities\SaasActivity;
use Modules\Superadmin\Entities\SaasStaff;

/** Logins for the owner's team. Only the owner opens this (SaasAccess refuses it to staff). */
class StaffController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()->can('saas.owner'), 403);

            return $next($request);
        });
    }

    public function index()
    {
        $staff = SaasStaff::with('user')->orderByDesc('is_active')->orderBy('id')->get()->filter->user;
        $last = SaasActivity::whereIn('user_id', $staff->pluck('user_id'))->selectRaw('user_id, MAX(created_at) as at')->groupBy('user_id')->pluck('at', 'user_id');

        return view('superadmin::staff.index')->with(compact('staff', 'last'));
    }

    public function create()
    {
        return view('superadmin::staff.form')->with(['staff' => null, 'languages' => $this->languages()]);
    }

    public function edit($id)
    {
        return view('superadmin::staff.form')->with(['staff' => SaasStaff::with('user')->findOrFail($id), 'languages' => $this->languages()]);
    }

    public function store(Request $request)
    {
        $data = $this->check($request);
        DB::transaction(function () use ($data) {
            $user = User::create_user([
                'surname' => null, 'first_name' => $data['name'], 'last_name' => null,
                'username' => $data['username'], 'email' => null, 'password' => $data['password'], 'language' => $data['language'],
            ]);
            // belongs to the owner's business, without any role there
            $user->business_id = auth()->user()->business_id;
            $user->contact_number = $data['mobile'] ?? null;
            $user->save();
            SaasStaff::create(['user_id' => $user->id, 'permissions' => $data['permissions'] ?? [], 'is_active' => 1, 'created_by' => auth()->id()]);
        });
        SaasActivity::add('staff_added', null, ['name' => $data['name']]);

        return redirect('superadmin/staff')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.staff_saved')]);
    }

    public function update(Request $request, $id)
    {
        $staff = SaasStaff::with('user')->findOrFail($id);
        $data = $this->check($request, $staff->user_id);
        $on = $request->boolean('is_active');
        DB::transaction(function () use ($staff, $data, $on) {
            $user = $staff->user;
            $user->first_name = $data['name'];
            $user->last_name = null;
            $user->username = $data['username'];
            $user->contact_number = $data['mobile'] ?? null;
            $user->language = $data['language'];
            $user->allow_login = $on ? 1 : 0;
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
            $staff->update(['permissions' => $data['permissions'] ?? [], 'is_active' => $on]);
        });
        SaasActivity::add('staff_changed', null, ['name' => $data['name']]);

        return redirect('superadmin/staff')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.staff_saved')]);
    }

    /** The login goes away; what the person did stays in the activity history. */
    public function destroy($id)
    {
        $staff = SaasStaff::with('user')->findOrFail($id);
        $name = $staff->user->first_name;
        DB::transaction(function () use ($staff) {
            $staff->update(['is_active' => 0]);
            // free the username for the next person
            $staff->user->update(['allow_login' => 0, 'username' => mb_substr($staff->user->username, 0, 150).'_removed_'.$staff->user_id]);
            $staff->user->delete();
        });
        SaasActivity::add('staff_removed', null, ['name' => $name]);

        return redirect('superadmin/staff')->with('status', ['success' => 1, 'msg' => __('superadmin::saas.staff_removed')]);
    }

    protected function check(Request $request, $user_id = null)
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'username' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9._@-]+$/', 'not_in:'.implode(',', SaasAccess::ownerUsernames()), Rule::unique('users', 'username')->ignore($user_id)],
            'password' => [$user_id ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^[0-9০-৯+\-\s]{6,20}$/u'],
            'language' => ['required', Rule::in(array_keys(config('constants.langs')))],
            'permissions' => 'nullable|array',
            'permissions.*' => Rule::in(SaasAccess::PERMISSIONS),
        ], [
            'mobile.regex' => __('superadmin::saas.err_mobile'),
            'username.regex' => __('superadmin::saas.err_username'),
            'username.unique' => __('superadmin::saas.err_username_taken'),
            'username.not_in' => __('superadmin::saas.err_username_taken'),
            'password.min' => __('superadmin::saas.err_password'),
        ]);
    }

    protected function languages()
    {
        return array_map(fn ($l) => $l['full_name'], config('constants.langs'));
    }
}
