<?php

namespace App\Http\Controllers\ShipmentLead;

use App\Http\Controllers\Controller;
use App\Models\ShipmentLead\EmailAccount;
use App\Services\Email\ImapConnectionService;
use Illuminate\Http\Request;

class EmailAccountController extends Controller
{
    protected ImapConnectionService $connectionService;

    public function __construct(ImapConnectionService $connectionService)
    {
        $this->connectionService = $connectionService;
    }

    public function index()
    {
        $accounts = EmailAccount::withCount(['emails', 'leads'])->get();
        return view('shipment_leads.accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('shipment_leads.accounts.form', ['account' => new EmailAccount()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:shipment_email_accounts,email',
            'imap_host' => 'required|string|max:255',
            'imap_port' => 'required|integer',
            'imap_encryption' => 'nullable|string|in:ssl,tls,none',
            'auth_type' => 'nullable|string|in:password,microsoft_oauth',
            'imap_username' => 'required|string|max:255',
            'imap_password' => 'required_unless:auth_type,microsoft_oauth|nullable|string',
            'oauth_tenant_id' => 'required_if:auth_type,microsoft_oauth|nullable|string|max:255',
            'oauth_client_id' => 'required_if:auth_type,microsoft_oauth|nullable|string|max:255',
            'oauth_client_secret' => 'required_if:auth_type,microsoft_oauth|nullable|string',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|integer',
            'smtp_encryption' => 'nullable|string|in:ssl,tls,none',
            'inbox_folder' => 'required|string|max:255',
            'sent_folder' => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['auth_type'] = $validated['auth_type'] ?? 'password';
        if (empty($validated['imap_password'])) {
            $validated['imap_password'] = '';
        }

        $account = EmailAccount::create($validated);

        return redirect()->route('shipment-leads.accounts.index')
            ->with('success', "Email account '{$account->name}' created successfully!");
    }

    public function edit($id)
    {
        $account = EmailAccount::findOrFail($id);
        return view('shipment_leads.accounts.form', compact('account'));
    }

    public function update(Request $request, $id)
    {
        $account = EmailAccount::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:shipment_email_accounts,email,' . $account->id,
            'imap_host' => 'required|string|max:255',
            'imap_port' => 'required|integer',
            'imap_encryption' => 'nullable|string|in:ssl,tls,none',
            'auth_type' => 'nullable|string|in:password,microsoft_oauth',
            'imap_username' => 'required|string|max:255',
            'imap_password' => 'nullable|string',
            'oauth_tenant_id' => 'required_if:auth_type,microsoft_oauth|nullable|string|max:255',
            'oauth_client_id' => 'required_if:auth_type,microsoft_oauth|nullable|string|max:255',
            'oauth_client_secret' => 'nullable|string',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|integer',
            'smtp_encryption' => 'nullable|string|in:ssl,tls,none',
            'inbox_folder' => 'required|string|max:255',
            'sent_folder' => 'required|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['auth_type'] = $validated['auth_type'] ?? 'password';
        $validated['last_error'] = null;

        if (empty($validated['imap_password'])) {
            unset($validated['imap_password']);
        }
        if (empty($validated['oauth_client_secret'])) {
            unset($validated['oauth_client_secret']);
        }

        $account->update($validated);

        return redirect()->route('shipment-leads.accounts.index')
            ->with('success', "Email account '{$account->name}' updated successfully!");
    }

    public function destroy($id)
    {
        $account = EmailAccount::findOrFail($id);
        $account->delete();

        return redirect()->route('shipment-leads.accounts.index')
            ->with('success', "Email account deleted successfully!");
    }

    public function testConnection(Request $request)
    {
        $account = new EmailAccount($request->only([
            'name', 'email', 'imap_host', 'imap_port', 'imap_encryption',
            'auth_type', 'imap_username', 'oauth_tenant_id', 'oauth_client_id',
            'inbox_folder', 'sent_folder'
        ]));

        $existing = $request->filled('id') ? EmailAccount::find($request->id) : null;

        $password = $request->input('imap_password');
        if (!empty($password)) {
            $account->imap_password = $password;
        } elseif ($existing) {
            $account->imap_password = $existing->decrypted_password;
        }

        $clientSecret = $request->input('oauth_client_secret');
        if (!empty($clientSecret)) {
            $account->oauth_client_secret = $clientSecret;
        } elseif ($existing) {
            $account->oauth_client_secret = $existing->decrypted_client_secret;
        }

        $result = $this->connectionService->testConnection($account);

        return response()->json($result);
    }
}
