<?php

namespace App\Services\Exam;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicSessionTokenService
{
    public function current(int $sessionId): ?object
    {
        return DB::transaction(function () use ($sessionId): ?object {
            $session = DB::table('exam_public_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if (! $session || $session->status !== 'published' || $session->closes_at <= now()) {
                return null;
            }

            $tokens = DB::table('exam_public_session_tokens')->where('exam_public_session_id', $sessionId);
            $token = (clone $tokens)->latest('id')->lockForUpdate()->first();
            $expiresAt = $session->closes_at;
            if ($token) {
                (clone $tokens)->where('id', '!=', $token->id)->delete();
            }
            if ($token && $token->max_uses === null) {
                if ($token->expires_at !== $expiresAt) {
                    DB::table('exam_public_session_tokens')->where('id', $token->id)->update([
                        'expires_at' => $expiresAt,
                        'updated_at' => now(),
                    ]);

                    return DB::table('exam_public_session_tokens')->find($token->id);
                }

                return $token;
            }

            $values = [
                'token' => Str::upper(Str::random(5)), 'expires_at' => $expiresAt,
                'max_uses' => null, 'updated_at' => now(),
            ];
            if ($token) {
                DB::table('exam_public_session_tokens')->where('id', $token->id)->update($values);
                $id = $token->id;
            } else {
                $id = DB::table('exam_public_session_tokens')->insertGetId([
                    ...$values, 'exam_public_session_id' => $sessionId, 'created_at' => now(),
                ]);
            }

            return DB::table('exam_public_session_tokens')->find($id);
        }, 3);
    }
}
