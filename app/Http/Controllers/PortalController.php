<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\Signature;
use Illuminate\Http\Request;

/** Once an hour a portal asks how its switches should be, in case it missed a change. */
class PortalController extends Controller
{
    public function features(Request $request)
    {
        $school = School::where('key_id', (string) $request->header('X-Console-Portal'))->first();
        $time = (string) $request->header('X-Console-Time');
        $nonce = (string) $request->header('X-Console-Nonce');

        $good = $school && strlen($nonce) >= 16 && abs(time() - (int) $time) <= 600 && hash_equals(
            Signature::make($school->secret, 'GET', $request->path(), $time, $nonce, ''),
            (string) $request->header('X-Console-Signature')
        );
        if (! $good) {
            return response()->json(['ok' => false, 'message' => 'Unknown portal.'], 401);
        }

        $body = json_encode(['ok' => true, 'features' => (object) $school->features->mapWithKeys(fn ($f) => [$f->key => (int) $f->wanted])->all(),
            'access' => ['open' => ! $school->closed_wanted, 'message' => $school->closed_message]]);

        return response($body, 200, [
            'Content-Type' => 'application/json',
            'X-Console-Signature' => hash_hmac('sha256', $nonce."\n".$body, $school->secret),
        ]);
    }
}
