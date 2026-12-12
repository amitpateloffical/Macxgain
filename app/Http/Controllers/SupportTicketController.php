<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportTicketController extends Controller
{
    private const STATUSES = ['open', 'pending', 'closed'];

    /** User: list own tickets */
    public function myIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = SupportTicket::query()
            ->where('user_id', $user->id)
            ->with(['latestMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (SupportTicket $t) => $this->formatTicketSummary($t));

        return response()->json(['success' => true, 'data' => $tickets]);
    }

    /** User: create ticket + first message */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Admins cannot raise user tickets.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|min:3|max:200',
            'message' => 'required|string|min:2|max:5000',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $ticket = DB::transaction(function () use ($request, $user) {
            $now = now();
            $ticket = SupportTicket::create([
                'user_id' => $user->id,
                'subject' => trim($request->input('subject')),
                'status' => 'open',
                'last_message_at' => $now,
            ]);

            SupportTicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_id' => $user->id,
                'sender_role' => 'user',
                'body' => trim($request->input('message')),
            ]);

            return $ticket->load(['latestMessage', 'messages.sender']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Support ticket created.',
            'data' => $this->formatTicketDetail($ticket),
        ], 201);
    }

    /** User or admin: ticket detail + messages */
    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = SupportTicket::with(['user:id,name,email,phone', 'messages.sender:id,name'])
            ->find($id);

        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        if (!$this->canAccess($request, $ticket)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatTicketDetail($ticket),
        ]);
    }

    /**
     * Poll helper: messages after a given id (while chat is open).
     * Query: ?after_id=123
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        $ticket = SupportTicket::find($id);
        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }
        if (!$this->canAccess($request, $ticket)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $afterId = (int) $request->query('after_id', 0);
        $query = SupportTicketMessage::query()
            ->with('sender:id,name')
            ->where('ticket_id', $ticket->id)
            ->orderBy('id');

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $messages = $query->limit(200)->get()->map(fn ($m) => $this->formatMessage($m));

        return response()->json([
            'success' => true,
            'data' => [
                'ticket_id' => $ticket->id,
                'status' => $ticket->status,
                'messages' => $messages,
            ],
        ]);
    }

    /** User or admin: post a reply */
    public function reply(Request $request, int $id): JsonResponse
    {
        $ticket = SupportTicket::find($id);
        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }
        if (!$this->canAccess($request, $ticket)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($ticket->status === 'closed') {
            return response()->json(['success' => false, 'message' => 'Ticket is closed. Re-open it to reply.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'message' => 'required|string|min:1|max:5000',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = $request->user();
        $role = $user->is_admin ? 'admin' : 'user';

        $message = DB::transaction(function () use ($ticket, $user, $role, $request) {
            $msg = SupportTicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_id' => $user->id,
                'sender_role' => $role,
                'body' => trim($request->input('message')),
            ]);

            $ticket->last_message_at = now();
            // Admin reply -> pending (waiting on user). User reply -> open (needs admin).
            if ($role === 'admin' && $ticket->status !== 'closed') {
                $ticket->status = 'pending';
            } elseif ($role === 'user' && $ticket->status !== 'closed') {
                $ticket->status = 'open';
            }
            $ticket->save();

            return $msg->load('sender:id,name');
        });

        return response()->json([
            'success' => true,
            'message' => 'Reply sent.',
            'data' => $this->formatMessage($message),
        ]);
    }

    /** User or admin: close ticket */
    public function close(Request $request, int $id): JsonResponse
    {
        $ticket = SupportTicket::find($id);
        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }
        if (!$this->canAccess($request, $ticket)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $ticket->status = 'closed';
        $ticket->save();

        return response()->json([
            'success' => true,
            'message' => 'Ticket closed.',
            'data' => $this->formatTicketSummary($ticket->fresh('latestMessage')),
        ]);
    }

    /** Admin: reopen ticket */
    public function reopen(Request $request, int $id): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $ticket = SupportTicket::find($id);
        if (!$ticket) {
            return response()->json(['success' => false, 'message' => 'Ticket not found'], 404);
        }

        $ticket->status = 'open';
        $ticket->save();

        return response()->json([
            'success' => true,
            'message' => 'Ticket reopened.',
            'data' => $this->formatTicketSummary($ticket->fresh('latestMessage')),
        ]);
    }

    /** Admin: all tickets inbox */
    public function adminIndex(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $query = SupportTicket::query()
            ->with(['user:id,name,email,phone', 'latestMessage'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($status && in_array($status, self::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($inner) use ($q) {
                $inner->where('subject', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $tickets = $query->limit(200)->get()->map(fn (SupportTicket $t) => $this->formatTicketSummary($t, true));

        return response()->json(['success' => true, 'data' => $tickets]);
    }

    private function canAccess(Request $request, SupportTicket $ticket): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }
        if ($user->is_admin) {
            return true;
        }
        return (int) $ticket->user_id === (int) $user->id;
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();
        return $user && (bool) $user->is_admin;
    }

    private function formatTicketSummary(SupportTicket $ticket, bool $withUser = false): array
    {
        $latest = $ticket->relationLoaded('latestMessage') ? $ticket->latestMessage : null;
        $row = [
            'id' => $ticket->id,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'last_message_at' => optional($ticket->last_message_at)->toISOString(),
            'created_at' => optional($ticket->created_at)->toISOString(),
            'latest_message' => $latest ? [
                'id' => $latest->id,
                'body' => mb_strimwidth($latest->body, 0, 120, '…'),
                'sender_role' => $latest->sender_role,
                'created_at' => optional($latest->created_at)->toISOString(),
            ] : null,
        ];

        if ($withUser) {
            $row['user'] = [
                'id' => $ticket->user->id ?? $ticket->user_id,
                'name' => $ticket->user->name ?? '',
                'email' => $ticket->user->email ?? '',
                'phone' => $ticket->user->phone ?? '',
            ];
        }

        return $row;
    }

    private function formatTicketDetail(SupportTicket $ticket): array
    {
        $messages = $ticket->relationLoaded('messages')
            ? $ticket->messages
            : $ticket->messages()->with('sender:id,name')->get();

        return [
            'id' => $ticket->id,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'user_id' => $ticket->user_id,
            'user' => $ticket->relationLoaded('user') && $ticket->user ? [
                'id' => $ticket->user->id,
                'name' => $ticket->user->name,
                'email' => $ticket->user->email,
                'phone' => $ticket->user->phone,
            ] : null,
            'last_message_at' => optional($ticket->last_message_at)->toISOString(),
            'created_at' => optional($ticket->created_at)->toISOString(),
            'messages' => $messages->map(fn ($m) => $this->formatMessage($m))->values(),
        ];
    }

    private function formatMessage(SupportTicketMessage $m): array
    {
        return [
            'id' => $m->id,
            'ticket_id' => $m->ticket_id,
            'sender_id' => $m->sender_id,
            'sender_role' => $m->sender_role,
            'sender_name' => $m->relationLoaded('sender') && $m->sender ? $m->sender->name : null,
            'body' => $m->body,
            'created_at' => optional($m->created_at)->toISOString(),
        ];
    }
}
