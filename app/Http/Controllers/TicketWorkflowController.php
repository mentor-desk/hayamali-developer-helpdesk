<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidTicketTransition;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketWorkflowController extends Controller
{
    public function assign(Request $request, Ticket $ticket): JsonResponse
    {
        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $agent = User::findOrFail($validated['agent_id']);

        try {
            $ticket->assignTo($agent);
            $ticket->save();
        } catch (InvalidTicketTransition $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $ticket->status->value, 'agent_id' => $ticket->agent_id]);
    }

    public function close(Ticket $ticket): JsonResponse
    {
        try {
            $ticket->close();
            $ticket->save();
        } catch (InvalidTicketTransition $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $ticket->status->value]);
    }

    public function reopen(Ticket $ticket): JsonResponse
    {
        try {
            $ticket->reopen();
            $ticket->save();
        } catch (InvalidTicketTransition $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $ticket->status->value]);
    }
}
