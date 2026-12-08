<?php

namespace App\Http\Controllers;

use App\Models\ChatThread;
use App\Models\Trainer;
use App\Services\Memberships;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $isClient = $request->user()->role === 'client';
        $threads = ChatThread::forParticipant($request->user())->with(['user', 'trainer.user'])
            ->latest('updated_at')->paginate(20)->through(fn (ChatThread $thread) => [
                'id' => $thread->id,
                'partner' => $isClient ? $thread->trainer->user->name : $thread->user->name,
            ]);

        return view('chat', compact('threads', 'isClient'));
    }

    public function open(Request $request, Trainer $trainer)
    {
        $thread = DB::transaction(function () use ($request, $trainer) {
            $trainer = Trainer::query()->lockForUpdate()->findOrFail($trainer->id);
            $pair = ['trainer_id' => $trainer->id, 'user_id' => $request->user()->id];
            $existing = ChatThread::where($pair)->first();
            if ($existing) {
                return $existing;
            }

            if (! $trainer->is_active) {
                throw ValidationException::withMessages(['trainer' => 'Тренер недоступен для нового диалога.']);
            }

            return ChatThread::create($pair);
        }, 3);

        return redirect()->route('chat.show', $thread);
    }

    public function show(Request $request, ChatThread $thread)
    {
        $thread->load(['user', 'trainer.user']);
        $messages = $thread->messages()->with('sender')->latest('id')->paginate(30);
        $chronologicalMessages = $messages->getCollection()->reverse()->map(fn ($message) => [
            'sender' => $message->sender->name,
            'time' => $message->created_at->setTimezone(Memberships::TIMEZONE)->format('d.m.Y H:i'),
            'body' => $message->body,
        ]);
        $partner = $request->user()->role === 'client' ? $thread->trainer->user->name : $thread->user->name;

        return view('chat', compact('thread', 'messages', 'chronologicalMessages', 'partner'));
    }

    public function send(Request $request, ChatThread $thread)
    {
        if (is_string($request->body)) {
            $request->merge(['body' => trim($request->body)]);
        }
        $data = $request->validate(['body' => 'required|string|max:2000']);

        DB::transaction(function () use ($request, $thread, $data) {
            $thread->touch();
            $thread->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
        }, 3);

        return redirect()->route('chat.show', $thread);
    }
}
