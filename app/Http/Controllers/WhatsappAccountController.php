<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ScopesRecords;
use App\Models\User;
use App\Models\WhatsappAccount;
use Illuminate\Http\Request;

class WhatsappAccountController extends Controller
{
    use ScopesRecords;

    public function index()
    {
        $accounts = WhatsappAccount::visibleTo(auth()->user())
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.accounts.index', compact('accounts'));
    }

    public function create()
    {
        $users = auth()->user()->isSuperAdmin() ? User::orderBy('name')->get() : collect();
        return view('admin.accounts.create', compact('users'));
    }

    public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'name'                => 'required|string|max:255',
            'phone_number_id'     => 'required|string',
            'business_id'         => 'nullable|string',
            'access_token'        => 'required|string',
            'api_version'         => 'nullable|string|max:20',
            'webhook_verify_token'=> 'nullable|string',
            'user_id'             => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $userId = auth()->id();
        if (auth()->user()->isSuperAdmin() && $request->filled('user_id')) {
            $userId = (int) $request->input('user_id');
        }

        $account = WhatsappAccount::create([
            'name'                  => $request->input('name'),
            'phone_number_id'       => $request->input('phone_number_id'),
            'business_id'           => $request->input('business_id'),
            'access_token_encrypted' => \App\Services\EncryptionService::encrypt($request->input('access_token')),
            'api_version'           => $request->input('api_version', 'v25.0'),
            'webhook_verify_token'  => $request->input('webhook_verify_token'),
            'is_active'             => true,
            'user_id'               => $userId,
        ]);

        return redirect()->route('admin.accounts.index')->with('success', 'Account created successfully!');
    }

    public function edit(WhatsappAccount $account)
    {
        $account = $this->visibleAccount($account);
        $users = auth()->user()->isSuperAdmin() ? User::orderBy('name')->get() : collect();
        return view('admin.accounts.edit', compact('account', 'users'));
    }

    public function update(Request $request, WhatsappAccount $account)
    {
        $account = $this->visibleAccount($account);

        $validator = \Validator::make($request->all(), [
            'name'                => 'required|string|max:255',
            'phone_number_id'     => 'required|string',
            'business_id'         => 'nullable|string',
            'access_token'        => 'nullable|string',
            'api_version'         => 'nullable|string|max:20',
            'webhook_verify_token'=> 'nullable|string',
            'is_active'           => 'boolean',
            'user_id'             => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = [
            'name'                 => $request->input('name'),
            'phone_number_id'      => $request->input('phone_number_id'),
            'business_id'          => $request->input('business_id'),
            'api_version'          => $request->input('api_version', 'v25.0'),
            'webhook_verify_token' => $request->input('webhook_verify_token'),
            'is_active'            => (bool) $request->input('is_active', true),
        ];

        if (auth()->user()->isSuperAdmin()) {
            $data['user_id'] = $request->filled('user_id') ? (int) $request->input('user_id') : $account->user_id;
        }

        if ($request->filled('access_token')) {
            $data['access_token_encrypted'] = \App\Services\EncryptionService::encrypt($request->input('access_token'));
        }

        $account->update($data);

        return redirect()->route('admin.accounts.index')->with('success', 'Account updated!');
    }

    public function destroy(WhatsappAccount $account)
    {
        $account = $this->visibleAccount($account);
        $account->delete();
        return redirect()->route('admin.accounts.index')->with('success', 'Account deleted.');
    }

    /**
     * Return templates for a given account as JSON (for AJAX).
     */
    public function templates(WhatsappAccount $account)
    {
        $account = $this->visibleAccount($account);
        $templates = $account->templates()->get(['id', 'name', 'language_code', 'header_type', 'body_variables']);
        return response()->json(['templates' => $templates]);
    }
}