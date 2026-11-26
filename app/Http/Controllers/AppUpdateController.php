<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppUpdateController extends Controller
{
    public function show(string $channel): JsonResponse
    {
        $record = DB::table('app_updates')->where('channel', $channel)->firstOrFail();

        return response()->json(['success' => true, 'data' => json_decode($record->published ?? 'null')]);
    }

    public function settings(string $channel): JsonResponse
    {
        $record = DB::table('app_updates')->where('channel', $channel)->firstOrFail();

        return response()->json(['success' => true, 'data' => [
            'draft' => json_decode($record->draft ?? 'null'),
            'published' => json_decode($record->published ?? 'null'),
        ]]);
    }

    public function save(Request $request, string $channel): JsonResponse
    {
        $draft = $request->validate([
            'version' => ['required', 'string', 'max:50'],
            'latest_build' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'minimum_supported_build' => ['required', 'integer', 'min:1', 'lte:latest_build'],
            'update_url' => ['required', 'url:https', 'max:2048'],
            'release_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $draft['latest_build'] = (int) $draft['latest_build'];
        $draft['minimum_supported_build'] = (int) $draft['minimum_supported_build'];
        DB::table('app_updates')->where('channel', $channel)->update(['draft' => json_encode($draft, JSON_THROW_ON_ERROR)]);

        return $this->settings($channel);
    }

    public function publish(string $channel): JsonResponse
    {
        $release = DB::table('app_updates')->where('channel', $channel);
        abort_unless($release->whereNotNull('draft')->exists(), 422, 'Save a draft before publishing.');
        $release->update(['published' => DB::raw('draft')]);

        return $this->settings($channel);
    }

    public function unpublish(string $channel): JsonResponse
    {
        DB::table('app_updates')->where('channel', $channel)->update(['published' => null]);

        return $this->settings($channel);
    }
}
