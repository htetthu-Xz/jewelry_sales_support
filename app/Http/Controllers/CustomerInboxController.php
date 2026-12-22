<?php

namespace App\Http\Controllers;

use App\Services\CustomerInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CustomerInboxController extends Controller
{
    public function open(Request $request, CustomerInbox $inbox, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->to($inbox->target($notification));
    }
}
