<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('notifications')
            ->whereNull('read_at')
            ->orderBy('created_at')
            ->get()
            ->each(function ($notification) {
                $data = json_decode($notification->data, true);
                $messageId = $data['message_id'] ?? null;
                $message = $messageId
                    ? DB::table('messages')->where('id', $messageId)->first(['is_read'])
                    : null;

                if (! $message || $message->is_read) {
                    DB::table('notifications')
                        ->where('id', $notification->id)
                        ->update(['read_at' => now()]);
                }
            });
    }

    public function down(): void
    {
        // Read state cannot be restored.
    }
};
